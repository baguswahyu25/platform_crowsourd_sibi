<?php

namespace App\Http\Controllers;

use App\Services\DatasetNeedService;
use App\Services\DatasetService;
use App\Services\SibiTaxonomyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContributorController extends Controller
{
    public function __construct(
        protected DatasetService $datasetService,
        protected DatasetNeedService $needService
    ) {}

    public function dashboard(): View
    {
        $userId = auth()->id() ?? 0;
        $myDatasets = $this->datasetService->getUserDatasets($userId);
        $needs = $this->needService->getActiveNeeds();

        return view('pages.dashboard.contributor', compact('myDatasets', 'needs'));
    }

    public function datasets(): View
    {
        $userId = auth()->id() ?? 0;
        $myDatasets = $this->datasetService->getUserDatasets($userId);
        $attempts = \App\Models\InitialValidationAttempt::where('user_id', $userId)->latest()->limit(20)->get();

        return view('pages.contributor.dataset.index', compact('myDatasets', 'attempts'));
    }

    public function upload(Request $request): View|RedirectResponse
    {
        $needs = $this->needService->getActiveNeeds();
        $selectedNeed = null;

        if ($request->filled('need_id')) {
            $needId = (int) $request->query('need_id');
            $selectedNeed = $needs->firstWhere('id', $needId);
            if (!$selectedNeed) {
                return redirect()->route('contributor.kebutuhan.index')
                    ->with('error', 'Kebutuhan dataset yang dipilih sudah dinonaktifkan atau tidak ditemukan dalam daftar aktif.');
            }
        } elseif ($request->filled('label')) {
            $selectedNeed = $needs->firstWhere('title', $request->query('label'));
        }

        $taxonomyTree = SibiTaxonomyService::frontendTree();
        $requestedCategory = $request->query('category');
        $uploadCategory = is_string($requestedCategory) ? SibiTaxonomyService::resolveCategoryId($requestedCategory) : null;

        return view('pages.contributor.dataset.upload', compact('needs', 'selectedNeed', 'taxonomyTree', 'uploadCategory'));
    }

    public function kebutuhan(): View
    {
        $needs = $this->needService->getActiveNeeds();
        $taxonomyTree = SibiTaxonomyService::frontendTree();

        return view('pages.contributor.kebutuhan.index', compact('needs', 'taxonomyTree'));
    }
}
