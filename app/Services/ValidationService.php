<?php

namespace App\Services;

use App\Enums\DatasetStatus;
use App\Models\Dataset;
use App\Models\DatasetNeed;
use App\Models\Validation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ValidationService
{
    public function validateDataset(int $datasetId, int $validatorId, string $status, ?string $notes): ?Validation
    {
        return DB::transaction(function () use ($datasetId, $validatorId, $status, $notes) {
            $dataset = Dataset::query()->lockForUpdate()->findOrFail($datasetId);
            if ($dataset->status !== DatasetStatus::WAITING_EXPERT_VALIDATION
                || $dataset->auto_validation_status !== 'passed') {
                throw ValidationException::withMessages(['status' => 'Dataset ini tidak berada dalam antrean validasi pakar.']);
            }

            $source = ltrim(str_replace(['public/', 'storage/'], '', $dataset->file_path), '/');
            if ($status === 'validated') {
                if ($dataset->usesPrivateMedia()) {
                    $path = $dataset->privateMediaPath();
                    if ($path === null || filesize($path) <= 0) {
                        throw ValidationException::withMessages(['media' => 'Berkas video tidak tersedia. Dataset tetap dalam antrean.']);
                    }

                    DB::afterCommit(fn () => $this->publishPrivateVideo($dataset, $path));
                } else {
                    $dataset->file_path = $this->publishVideo($source);
                }
                $dataset->status = DatasetStatus::VALIDATED;
                $dataset->save();

                return Validation::create([
                    'dataset_id' => $datasetId,
                    'validator_id' => $validatorId,
                    'status' => 'validated',
                    'feedback' => $notes,
                ]);
            }

            $dataset->update([
                'status' => DatasetStatus::REJECTED,
                'rejection_reason' => $notes,
            ]);

            if ($dataset->dataset_need_id) {
                DatasetNeed::whereKey($dataset->dataset_need_id)
                    ->where('current_count', '>', 0)
                    ->decrement('current_count');
            }

            return Validation::create([
                'dataset_id' => $datasetId,
                'validator_id' => $validatorId,
                'status' => 'rejected',
                'feedback' => $notes,
                'rejection_reason' => $notes,
            ]);
        });
    }

    private function publishPrivateVideo(Dataset $dataset, string $path): void
    {
        $url = rtrim((string) config('filesystems.disks.r2.url'), '/');
        if ($url === '' || !config('filesystems.disks.r2.key')
            || !config('filesystems.disks.r2.secret') || !config('filesystems.disks.r2.bucket')) {
            return;
        }

        try {
            if (!Dataset::layeredValidated()->whereKey($dataset->id)->exists()) {
                return;
            }

            $stream = fopen($path, 'rb');
            if ($stream === false) {
                return;
            }

            try {
                $remote = Storage::disk('r2');
                $target = 'repository/'.basename($path);
                if ($remote->put($target, $stream) && $remote->size($target) === filesize($path)) {
                    Dataset::layeredValidated()->whereKey($dataset->id)
                        ->where('file_path', $dataset->file_path)
                        ->update(['file_path' => $url.'/'.$target]);
                }
            } finally {
                fclose($stream);
            }
        } catch (\Throwable $e) {
            Log::warning('Publikasi ke R2 gagal. Video tetap tersedia melalui repository lokal.');
        }
    }

    private function publishVideo(string $source): string
    {
        $local = Storage::disk('public');

        if ($source === '' || !$local->exists($source) || $local->size($source) <= 0) {
            throw ValidationException::withMessages(['media' => 'Berkas video tidak tersedia. Dataset tetap dalam antrean.']);
        }

        $target = 'repository/'.basename($source);
        $r2Url = rtrim((string) config('filesystems.disks.r2.url'), '/');
        if ($r2Url !== '' && config('filesystems.disks.r2.key')
            && config('filesystems.disks.r2.secret') && config('filesystems.disks.r2.bucket')) {
            try {
                $stream = $local->readStream($source);
                if (is_resource($stream)) {
                    try {
                        $remote = Storage::disk('r2');
                        if ($remote->put($target, $stream) && $remote->size($target) === $local->size($source)) {
                            DB::afterCommit(function () use ($local, $source) {
                                try {
                                    $local->delete($source);
                                } catch (\Throwable $e) {
                                    Log::warning('Salinan lokal video belum dapat dibersihkan setelah publikasi.');
                                }
                            });

                            return $r2Url.'/'.$target;
                        }
                    } finally {
                        fclose($stream);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Publikasi video ke R2 gagal. Repository lokal akan dicoba.');
            }
        }

        try {
            if ($local->copy($source, $target) && $local->size($target) === $local->size($source)) {
                return $target;
            }
        } catch (\Throwable $e) {
            Log::warning('Publikasi video ke repository lokal gagal.');
        }

        throw ValidationException::withMessages(['media' => 'Berkas video gagal dipublikasikan. Dataset tetap dalam antrean.']);
    }
}
