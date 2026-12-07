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
                $dataset->file_path = $this->publishVideo($source);
                $dataset->status = DatasetStatus::VALIDATED;
                $dataset->save();

                return Validation::create([
                    'dataset_id' => $datasetId,
                    'validator_id' => $validatorId,
                    'status' => 'validated',
                    'feedback' => $notes,
                ]);
            }

            if ($source !== '') {
                Storage::disk('public')->delete($source);
            }

            if ($dataset->dataset_need_id) {
                DatasetNeed::whereKey($dataset->dataset_need_id)
                    ->where('current_count', '>', 0)
                    ->decrement('current_count');
            }

            Validation::where('dataset_id', $datasetId)->delete();
            $dataset->delete();

            return null;
        });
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
