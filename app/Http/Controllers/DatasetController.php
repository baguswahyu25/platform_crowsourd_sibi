<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDatasetRequest;
use App\Models\Dataset;
use App\Models\InitialValidationAttempt;
use App\Models\DatasetNeed;
use App\Services\DatasetService;
use App\Services\SibiTaxonomyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DatasetController extends Controller
{
    public function __construct(
        protected DatasetService $datasetService
    ) {}

    public function detail(int $id): View
    {
        $dataset = Dataset::with(['user', 'datasetNeed', 'validation'])->findOrFail($id);

        $user = auth()->user();
        $isOwner = $user && $user->id === $dataset->user_id;
        $role = $user ? (is_object($user->role) ? $user->role->value : $user->role) : null;
        $isAdminOrValidator = in_array($role, ['admin', 'validator']);
        $datasetStatus = is_object($dataset->status) ? $dataset->status->value : $dataset->status;
        $isPublic = $datasetStatus === 'validated' && Dataset::publiclyAvailable()->whereKey($dataset->id)->exists();

        if (!$isOwner && !$isAdminOrValidator && !$isPublic) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat rincian dataset kontributor lain.');
        }

        return view('pages.dataset.detail', compact('dataset', 'id'));
    }

    public function media(Request $request, Dataset $dataset): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $user = $request->user();
        abort_unless((int) $user->id === (int) $dataset->user_id
            || in_array($user->role->value ?? $user->role, ['admin', 'validator'], true), 403);

        $path = $dataset->privateMediaPath();
        abort_if($path === null, 404);

        return response()->file($path, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function store(Request $request): RedirectResponse
    {
        $needId = $request->input('dataset_need_id');
        $rawCat = $request->input('category_id') ?? $request->input('category') ?? '';
        $catId = is_string($rawCat) ? SibiTaxonomyService::resolveCategoryId($rawCat) : null;
        $uploadFlow = $request->input('upload_flow', '');

        // Helper redirect jika terjadi kesalahan agar tetap berada pada halaman unggah yang sesuai (Entry Point Design 1 vs Design 2)
        $redirectWithError = function (string $errorMsg, string $field = 'sign_label') use ($needId, $catId, $uploadFlow) {
            if ($uploadFlow === 'locked' && filter_var($needId, FILTER_VALIDATE_INT)) {
                return redirect()->route('contributor.dataset.upload', ['need_id' => $needId])
                    ->withInput()
                    ->withErrors([$field => $errorMsg])
                    ->with('error', $errorMsg);
            }
            $queryParams = [];
            if ($catId && $catId !== 'alphabet') {
                $queryParams['category'] = $catId;
            }
            return redirect()->route('contributor.dataset.upload', $queryParams)
                ->withInput()
                ->withErrors([$field => $errorMsg])
                ->with('error', $errorMsg);
        };

        // 1. Validasi Ketat Kategori, Subkategori, Kelompok, dan Label Sesuai Struktur Resmi
        if (!$catId) {
            return $redirectWithError('Kategori dataset tidak valid atau sudah dinonaktifkan dari pilihan pengunggahan terbaru.', 'category');
        }

        $metadata = Validator::make($request->all(), StoreDatasetRequest::taxonomyRules($catId));
        if ($metadata->fails()) {
            return $redirectWithError($metadata->errors()->first(), $metadata->errors()->keys()[0]);
        }

        $subcategory = $request->input('subcategory');
        $wordGroup = $request->input('word_group');
        $signLabel = $request->input('sign_label');
        $storyContent = null;
        $categoryName = SibiTaxonomyService::categoryName($catId);

        if ($catId === 'sentence') {
            $storyContent = $request->input('sentence_content');
            if ($signLabel === null && mb_strlen($storyContent) > 255) {
                return $redirectWithError('Isi label singkat untuk teks kalimat yang melebihi 255 karakter.');
            }
            $signLabel ??= $storyContent;
            $title = Str::limit($storyContent, 50);
        } elseif ($catId === 'short_story') {
            $storyContent = $request->input('story_content');
            $title = $request->input('title');
        } else {
            $title = 'Peragaan ' . $signLabel;
        }

        if (!SibiTaxonomyService::isValidCombination($catId, $subcategory, $wordGroup, $signLabel)) {
            return $redirectWithError('Kombinasi kategori, subkategori, kelompok, dan label SIBI tidak valid atau tidak sesuai dengan daftar resmi.');
        }

        if (SibiTaxonomyService::isDynamic($catId)) {
            $subcategory = null;
            if ($needId !== null) {
                $need = DatasetNeed::find($needId);
                if (!$need || $need->status->value !== 'active' || $need->taxonomy_category_id !== $catId
                    || !SibiTaxonomyService::isDynamicNeed($need->category, $need->category_id, $need->subcategory, $need->title)) {
                    return $redirectWithError('Kebutuhan dataset dinamis harus aktif dan sesuai dengan kategori yang dipilih.', 'dataset_need_id');
                }
            }
        } else {
            $needQuery = DatasetNeed::forTaxonomyLabel($catId, $subcategory, $signLabel);
            $need = $needId !== null
                ? $needQuery->find($needId)
                : $needQuery->where('status', 'active')->orderBy('id')->first();

            if (!$need || $need->status->value !== 'active'
                || [$need->category_id, $need->category, $need->subcategory, $need->title] !== [$catId, $categoryName, $subcategory, $signLabel]) {
                return $redirectWithError('Kombinasi yang dipilih tidak sesuai dengan kebutuhan dataset aktif.');
            }
            $needId = $need->id;
        }

        // 3. Cek Kevalidan Berkas Video PHP sebelum Validasi Form Request
        if ($request->hasFile('dataset_file')) {
            $file = $request->file('dataset_file');
            if (!$file || !$file->isValid()) {
                $errorCode = $file ? $file->getError() : UPLOAD_ERR_NO_FILE;
                $errorMsg = match ($errorCode) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran berkas video melebihi batas maksimum pengunggahan server (10 MB). Silakan pilih video yang lebih kecil.',
                    UPLOAD_ERR_PARTIAL => 'Pengunggahan berkas video terputus. Silakan coba lagi.',
                    UPLOAD_ERR_NO_FILE => 'Berkas video tidak ditemukan. Silakan pilih berkas video.',
                    default => 'Berkas video tidak valid atau gagal diunggah ke server. Silakan periksa kembali berkas Anda.',
                };
                return $redirectWithError($errorMsg, 'dataset_file');
            }
        }

        // 4. Validasi Form Request Berkas Video (Maksimal 10 MB / 10240 KB)
        try {
            $request->validate([
                'dataset_file' => 'required|file|mimes:mp4,mov,avi,mkv,webm|max:10240',
            ], [
                'dataset_file.required' => 'Berkas video wajib dipilih sebelum melakukan pengunggahan.',
                'dataset_file.file' => 'Berkas yang diunggah harus berupa file video valid.',
                'dataset_file.mimes' => 'Format berkas video harus berupa MP4, MOV, AVI, MKV, atau WEBM.',
                'dataset_file.max' => 'Ukuran berkas video melebihi batas maksimum 10 MB.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first();
            return $redirectWithError($firstError ?? 'Validasi form pengunggahan gagal.', 'dataset_file');
        }

        $file = $request->file('dataset_file');

        try {
            $path = $file->store('candidates', 'dataset_candidates');
            if (!$path) {
                return $redirectWithError('Gagal menyimpan video unggahan.', 'dataset_file');
            }
            $extension = strtolower($file->getClientOriginalExtension());
            $fileSize = $file->getSize();
        } catch (\Throwable $e) {
            Log::error('Upload storage error: ' . $e->getMessage());
            return $redirectWithError('Gagal menyimpan berkas video ke storage server.', 'dataset_file');
        }

        // 5. Jalankan Skrip Python Validasi Kualitas Video (OpenCV & NumPy) secara Real Production
        $fullVideoPath = Storage::disk('dataset_candidates')->path($path);

        $pythonBinary = config('services.video_validation.python');
        if (!$pythonBinary || !file_exists($pythonBinary)) {
            $candidates = [
                '/home/driveenusa.it.com/public_html/ai_validation/venv/bin/python',
                '/usr/bin/python3',
                '/usr/local/bin/python3',
                '/usr/bin/python',
                'python3',
                'python',
                'C:/Users/asus/.pyenv/pyenv-win/versions/3.12.7/python.exe',
                'C:/Users/asus/.pyenv/pyenv-win/shims/python.bat',
                'C:/Users/asus/.pyenv/pyenv-win/shims/python.exe',
            ];
            foreach ($candidates as $c) {
                if ($c === 'python3' || $c === 'python' || file_exists($c)) {
                    $pythonBinary = $c;
                    break;
                }
            }
        }

        $userId = $request->user()->id;
        $recordAttempt = static function (string $status, array $output = [], array $reasons = [], ?int $datasetId = null) use ($userId, $catId, $signLabel): void {
            InitialValidationAttempt::create([
                'user_id' => $userId,
                'dataset_id' => $datasetId,
                'category_id' => $catId,
                'sign_label' => $signLabel,
                'status' => $status,
                'indicators' => array_intersect_key($output, array_flip(['video', 'resolution', 'fps', 'brightness', 'blur', 'freeze'])),
                'failure_reasons' => $reasons,
            ]);
        };

        try {
            $pythonResult = Process::run([$pythonBinary, base_path('ai_validation/analyze_video.py'), $fullVideoPath]);
            $output = json_decode($pythonResult->output(), true);
            $systemFailure = !$pythonResult->successful() || !is_array($output)
                || !is_bool($output['success'] ?? null)
                || ($output['success'] && !in_array($output['validation_status'] ?? null, ['passed', 'failed'], true))
                || (($output['validation_status'] ?? null) === 'passed'
                    && !isset($output['video']['width'], $output['video']['height'], $output['video']['fps'],
                        $output['video']['resolution_status'], $output['brightness']['score'], $output['brightness']['status'],
                        $output['blur']['score'], $output['blur']['status'], $output['freeze']['percentage'], $output['freeze']['status']));
        } catch (\Symfony\Component\Process\Exception\RuntimeException|\Illuminate\Process\Exceptions\ProcessTimedOutException) {
            $systemFailure = true;
            $output = null;
        }

        if ($systemFailure || !$output['success']) {
            Storage::disk('dataset_candidates')->delete($path);
            $message = $systemFailure
                ? 'Sistem gagal menjalankan pemeriksaan teknis video.'
                : ($output['message'] ?? 'Video tidak dapat dibaca oleh pemeriksaan teknis.');
            $recordAttempt($systemFailure ? 'system_error' : 'quality_failed', [], [$message]);

            return $redirectWithError($message, 'dataset_file');
        }

        $isPassed = $output['validation_status'] === 'passed';

        // Logging detail hasil analisis OpenCV
        Log::info('OpenCV Video Validation Result:', [
            'file_path' => $path,
            'file_exists' => file_exists($fullVideoPath),
            'file_size' => $fileSize,
            'video_width' => $output['video']['width'] ?? null,
            'video_height' => $output['video']['height'] ?? null,
            'video_fps' => $output['video']['fps'] ?? null,
            'fps_status' => $output['video']['fps_status'] ?? null,
            'resolution_status' => $output['video']['resolution_status'] ?? null,
            'brightness_score' => $output['brightness']['score'] ?? null,
            'brightness_status' => $output['brightness']['status'] ?? null,
            'blur_score' => $output['blur']['score'] ?? null,
            'blur_status' => $output['blur']['status'] ?? null,
            'freeze_percentage' => $output['freeze']['percentage'] ?? null,
            'freeze_status' => $output['freeze']['status'] ?? null,
            'final_status' => $output['validation_status'] ?? 'failed',
            'failure_reasons' => $output['failure_reasons'] ?? [],
        ]);

        if (!$isPassed) {
            Storage::disk('dataset_candidates')->delete($path);
            $recordAttempt('quality_failed', $output, $output['failure_reasons'] ?? []);

            session()->flash('failed_dataset', [
                'title' => $title,
                'category' => $categoryName,
                'subcategory' => $subcategory,
                'sign_label' => $signLabel,
                'dataset_need_id' => $needId,
                'story_content' => $storyContent,
                'category_id' => $catId,
                'description' => $request->input('description'),
                'brightness_score' => $output['brightness']['score'] ?? null,
                'brightness_status' => $output['brightness']['status'] ?? null,
                'blur_score' => $output['blur']['score'] ?? null,
                'blur_status' => $output['blur']['status'] ?? null,
                'freeze_percentage' => $output['freeze']['percentage'] ?? null,
                'freeze_status' => $output['freeze']['status'] ?? null,
                'video_width' => $output['video']['width'] ?? null,
                'video_height' => $output['video']['height'] ?? null,
                'video_fps' => $output['video']['fps'] ?? null,
                'fps_status' => $output['video']['fps_status'] ?? 'Sesuai Standar',
                'resolution_status' => $output['video']['resolution_status'] ?? null,
                'failure_reasons' => $output['failure_reasons'] ?? [],
                'auto_validation_status' => 'failed',
            ]);

            return redirect()->route('contributor.dataset.ai_check_failed', [
                'need_id' => $needId
            ]);
        }

        // 6. Simpan ke Database & Storage untuk Dataset yang Lolos Validasi Awal
        $datasetData = [
            'requires_layered_validation' => true,
            'title' => $title,
            'category' => $categoryName,
            'subcategory' => $subcategory ?: null,
            'sign_label' => $signLabel,
            'description' => $request->input('description') ?? $storyContent,
            'story_content' => $storyContent,
            'dataset_need_id' => $needId,
            'file_path' => $path,
            'file_type' => $extension,
            'file_size' => $fileSize,

            'brightness_score' => $output['brightness']['score'],
            'brightness_status' => $output['brightness']['status'],

            'blur_score' => $output['blur']['score'],
            'blur_status' => $output['blur']['status'],

            'freeze_percentage' => $output['freeze']['percentage'],
            'freeze_status' => $output['freeze']['status'],

            'video_width' => $output['video']['width'],
            'video_height' => $output['video']['height'],
            'video_fps' => $output['video']['fps'],
            'resolution_status' => $output['video']['resolution_status'],

            'auto_validation_status' => 'passed',
            'validation_message' => 'Video memenuhi kriteria analisis kualitas teknis Computer Vision (OpenCV).',
            'status' => 'waiting_expert_validation',
        ];
        try {
            $dataset = DB::transaction(function () use ($datasetData, $userId, $recordAttempt, $output) {
                $dataset = $this->datasetService->storeDataset($datasetData, $userId);
                $recordAttempt('passed', $output, [], $dataset->id);

                return $dataset;
            });
        } catch (\Throwable $error) {
            Storage::disk('dataset_candidates')->delete($path);
            throw $error;
        }

        return redirect()->route('contributor.dataset.ai_check', [
            'id' => $dataset->id,
            'need_id' => $needId
        ]);
    }

    public function aiCheckFailed(Request $request): View|RedirectResponse
    {
        $failedDataset = session('failed_dataset');
        if (!$failedDataset) {
            return redirect()->route('contributor.dataset.upload');
        }

        session()->flash('failed_dataset', $failedDataset);
        $needId = $request->query('need_id');

        return view('pages.contributor.dataset.ai_check_failed', compact('failedDataset', 'needId'));
    }

    public function validationResultFailed(Request $request): View|RedirectResponse
    {
        $failedDataset = session('failed_dataset');
        if (!$failedDataset) {
            return redirect()->route('contributor.dataset.upload');
        }

        if (SibiTaxonomyService::isDynamic($failedDataset['category_id'] ?? null)) {
            $categoryId = $failedDataset['category_id'];
            session()->flashInput([
                'category_id' => $categoryId,
                'title' => $failedDataset['title'],
                'sign_label' => $failedDataset['sign_label'],
                $categoryId === 'sentence' ? 'sentence_content' : 'story_content' => $failedDataset['story_content'],
                'description' => $failedDataset['description'] ?? null,
            ]);
        }

        return view('pages.contributor.dataset.validation_result_failed', compact('failedDataset'));
    }

    public function validationResult(Dataset $dataset): View
    {
        $user = auth()->user();
        $isOwner = $user && $user->id === $dataset->user_id;
        $role = $user ? (is_object($user->role) ? $user->role->value : $user->role) : null;
        $isAdminOrValidator = in_array($role, ['admin', 'validator']);

        if (!$isOwner && !$isAdminOrValidator) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat hasil validasi dataset kontributor lain.');
        }

        return view('pages.contributor.dataset.validation_result', compact('dataset'));
    }

    public function aiCheck(Request $request, int $id): View
    {
        $dataset = Dataset::findOrFail($id);
        $user = auth()->user();
        $isOwner = $user && $user->id === $dataset->user_id;
        $role = $user ? (is_object($user->role) ? $user->role->value : $user->role) : null;
        $isAdminOrValidator = in_array($role, ['admin', 'validator']);

        if (!$isOwner && !$isAdminOrValidator) {
            abort(403, 'Anda tidak memiliki hak akses untuk memeriksa dataset ini.');
        }

        $needId = $request->query('need_id');

        return view('pages.contributor.dataset.ai_check', compact('dataset', 'needId'));
    }
}
