<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RepositoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->query('search', ''));
        $category = trim($request->query('category', 'all'));

        $query = Dataset::publiclyAvailable()->with(['user', 'datasetNeed', 'approval.validator']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('sign_label', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($category !== 'all' && $category !== '') {
            $query->forCategory($category);
        }

        $datasets = $query->latest()->paginate(12)->withQueryString();

        return view('pages.repository.index', compact('datasets', 'search', 'category'));
    }

    public function show(int $id): View
    {
        $dataset = Dataset::publiclyAvailable()->with(['user', 'datasetNeed', 'approval.validator'])->findOrFail($id);

        return view('pages.repository.detail', compact('dataset'));
    }

    public function media(int $id): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $dataset = Dataset::publiclyAvailable()->findOrFail($id);
        $path = $dataset->privateMediaPath();
        abort_if($path === null, 404);

        return response()->file($path, ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function download(int $id)
    {
        $dataset = Dataset::publiclyAvailable()->findOrFail($id);

        if (empty($dataset->file_path)) {
            abort(404, 'Berkas dataset tidak ditemukan.');
        }

        if (str_starts_with($dataset->file_path, 'http://') || str_starts_with($dataset->file_path, 'https://')) {
            return redirect($dataset->file_path);
        }

        $cleanPath = ltrim(str_replace(['public/', 'storage/'], '', $dataset->file_path), '/');
        $ext = pathinfo($cleanPath, PATHINFO_EXTENSION) ?: ($dataset->file_type ?? 'mp4');
        $sanitizedLabel = Str::slug($dataset->sign_label ?? $dataset->title ?? 'dataset');
        $downloadFileName = "sibi-{$sanitizedLabel}-{$id}.{$ext}";

        if ($dataset->usesPrivateMedia()) {
            $path = $dataset->privateMediaPath();
            abort_if($path === null, 404);

            return response()->download($path, $downloadFileName);
        }

        if (Storage::disk('public')->exists($cleanPath)) {
            return Storage::disk('public')->download($cleanPath, $downloadFileName);
        }

        $fullPath = storage_path('app/public/' . $cleanPath);
        if (file_exists($fullPath)) {
            return response()->download($fullPath, $downloadFileName);
        }

        abort(404, 'Berkas fisik dataset tidak ditemukan pada storage server.');
    }
}
