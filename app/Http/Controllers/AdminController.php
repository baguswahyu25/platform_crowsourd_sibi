<?php

namespace App\Http\Controllers;

use App\Enums\DatasetNeedStatus;
use App\Enums\DatasetStatus;
use App\Http\Requests\StoreDatasetNeedRequest;
use App\Models\Dataset;
use App\Models\DatasetNeed;
use App\Services\DatasetNeedService;
use App\Services\DatasetService;
use App\Services\SibiTaxonomyService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(
        protected UserService $userService,
        protected DatasetService $datasetService,
        protected DatasetNeedService $needService
    ) {}

    public function dashboard(): View
    {
        $users = $this->userService->getAllUsers();
        $datasets = $this->datasetService->getAllDatasets();
        $needs = $this->needService->getActiveNeeds();

        return view('pages.dashboard.admin', compact('users', 'datasets', 'needs'));
    }

    public function kebutuhan(Request $request): View
    {
        $categoryFilter = $request->query('category', 'all');
        $subcategoryFilter = $request->query('subcategory', 'all');
        $groupFilter = $request->query('group', 'all');
        $statusFilter = $request->query('status', 'active');

        $allNeeds = $this->needService->getAllNeeds()->loadCount('datasets');

        $isActiveNeed = fn (DatasetNeed $need) =>
            $need->status !== DatasetNeedStatus::INACTIVE
            && $need->isSelectableTaxonomyNeed();

        $activeCount = $allNeeds->filter($isActiveNeed)->count();
        $inactiveCount = $allNeeds->count() - $activeCount;

        $needs = $allNeeds->filter(function ($n) use ($categoryFilter, $subcategoryFilter, $groupFilter, $statusFilter, $isActiveNeed) {
            if (($statusFilter === 'active' && !$isActiveNeed($n)) || ($statusFilter === 'inactive' && $isActiveNeed($n))) {
                return false;
            }

            if ($categoryFilter !== 'all') {
                $resolved = SibiTaxonomyService::resolveCategoryId($categoryFilter);
                $needCatId = $n->taxonomy_category_id ?? $n->category_id;
                if ($resolved === 'idiom_expression') {
                    if (!in_array($needCatId, ['idiom_expression', 'kata_majemuk', 'kata_imbuhan'], true)
                        && !in_array($n->category, ['Idiom/Ungkapan/Kata Majemuk', 'Kata Majemuk'], true)) {
                        return false;
                    }
                } elseif ($resolved) {
                    if ($needCatId !== $resolved && $n->category !== SibiTaxonomyService::categoryName($resolved)) {
                        return false;
                    }
                } elseif ($needCatId !== $categoryFilter && $n->category !== $categoryFilter) {
                    return false;
                }
            }

            if ($subcategoryFilter !== 'all' && ($n->subcategory ?? '') !== $subcategoryFilter) {
                return false;
            }

            if ($groupFilter !== 'all' && ($n->group_name ?? '') !== $groupFilter) {
                return false;
            }

            return true;
        })->values();

        $sentenceSubmissions = Dataset::forCategory('sentence')
            ->orderBy('id', 'desc')
            ->get();

        $shortStorySubmissions = Dataset::forCategory('short_story')
            ->orderBy('id', 'desc')
            ->get();

        $taxonomyTree = SibiTaxonomyService::frontendTree();

        $restoredEditNeed = request()->old('edit_need_id')
            ? $allNeeds->firstWhere('id', request()->old('edit_need_id'))
            : null;

        return view('pages.admin.kebutuhan.index', compact(
            'restoredEditNeed',
            'needs',
            'categoryFilter',
            'subcategoryFilter',
            'groupFilter',
            'statusFilter',
            'activeCount',
            'inactiveCount',
            'sentenceSubmissions',
            'shortStorySubmissions',
            'taxonomyTree'
        ));
    }

    public function storeNeed(Request $request): RedirectResponse
    {
        $validated = $request->validate(StoreDatasetNeedRequest::taxonomyRules($request));
        $catId = $validated['category_id'];
        $categoryName = SibiTaxonomyService::categoryName($catId);
        $subcategory = $validated['subcategory'] ?? null;
        $title = $validated['title'];

        $duplicate = DatasetNeed::forTaxonomyIdentity($catId, $subcategory, $title)->exists();

        if ($duplicate) {
            $msg = "Kebutuhan dataset untuk label \"{$title}\" pada kategori {$categoryName}" . ($subcategory ? " ({$subcategory})" : '') . " sudah terdaftar.";
            return redirect()->route('admin.kebutuhan.index')
                ->withInput()
                ->withErrors(['title' => $msg])
                ->with('error', $msg);
        }

        $adminId = auth()->id() ?? 1;
        $resolvedGroup = SibiTaxonomyService::groupFor($catId, $subcategory, $title);

        DatasetNeed::create([
            'title' => $title,
            'category' => $categoryName,
            'category_id' => $catId,
            'subcategory' => $subcategory,
            'description' => SibiTaxonomyService::defaultDescription([
                'category' => $categoryName,
                'subcategory' => $subcategory,
                'group' => $resolvedGroup,
                'title' => $title,
            ]),
            'current_count' => 0,
            'priority' => $validated['priority'],
            'status' => DatasetNeedStatus::ACTIVE,
            'created_by' => $adminId,
        ]);

        return redirect()->route('admin.kebutuhan.index')->with('success', 'Label predefined kebutuhan dataset berhasil ditambahkan.');
    }

    public function updateNeed(Request $request, int $id): RedirectResponse
    {
        $need = DatasetNeed::findOrFail($id);
        $request->merge(['edit_need_id' => $need->id]);
        $statusRule = ['status' => 'required|string|in:active,fulfilled,inactive'];

        if ($need->current_count > 0 || $need->datasets()->exists()) {
            $validated = $request->validate(['priority' => 'required|string|in:high,medium,low'] + $statusRule);
            foreach ([
                'category_id' => $need->category_id,
                'subcategory' => $need->subcategory,
                'word_group' => $need->group_name,
                'title' => $need->title,
            ] as $field => $stored) {
                if ($request->exists($field) && $request->input($field) !== $stored) {
                    return redirect()->route('admin.kebutuhan.index')
                        ->withInput()->withErrors(['title' => 'Identitas kebutuhan yang sudah memiliki video tidak dapat diubah.']);
                }
            }

            $need->update($validated);

            return redirect()->route('admin.kebutuhan.index')->with('success', 'Prioritas dan status kebutuhan dataset berhasil diperbarui.');
        }

        $validated = $request->validate(StoreDatasetNeedRequest::taxonomyRules($request) + $statusRule);
        $catId = $validated['category_id'];
        $categoryName = SibiTaxonomyService::categoryName($catId);
        $subcategory = $validated['subcategory'] ?? null;
        $title = $validated['title'];

        $duplicate = DatasetNeed::forTaxonomyIdentity($catId, $subcategory, $title)
            ->whereKeyNot($id)->exists();

        if ($duplicate) {
            $msg = "Label \"{$title}\" pada kategori {$categoryName} sudah digunakan oleh kebutuhan dataset lain.";
            return redirect()->route('admin.kebutuhan.index')
                ->withInput()
                ->withErrors(['title' => $msg])
                ->with('error', $msg);
        }

        if (SibiTaxonomyService::isDynamic($catId) && $need->isSelectableTaxonomyNeed()
            && $need->taxonomy_category_id === $catId && $need->title === $title) {
            $need->update(['priority' => $validated['priority'], 'status' => $validated['status']]);
            return redirect()->route('admin.kebutuhan.index')->with('success', 'Kebutuhan dataset berhasil diperbarui.');
        }

        $need->fill([
            'title' => $title,
            'category' => $categoryName,
            'category_id' => $catId,
            'subcategory' => $subcategory,
            'priority' => $validated['priority'],
            'status' => $validated['status'],
        ]);
        if ($need->isDirty(['title', 'category', 'category_id', 'subcategory'])) {
            $need->description = SibiTaxonomyService::defaultDescription([
                'category' => $categoryName,
                'subcategory' => $subcategory,
                'group' => SibiTaxonomyService::groupFor($catId, $subcategory, $title),
                'title' => $title,
            ]);
        }
        $need->save();

        return redirect()->route('admin.kebutuhan.index')->with('success', 'Kebutuhan dataset berhasil diperbarui.');
    }

    public function toggleNeedStatus(int $id): RedirectResponse
    {
        $need = DatasetNeed::findOrFail($id);
        $newStatus = ($need->status->value === 'active') ? DatasetNeedStatus::INACTIVE : DatasetNeedStatus::ACTIVE;
        $need->update(['status' => $newStatus]);

        return redirect()->route('admin.kebutuhan.index')->with('success', 'Status label predefined berhasil diubah.');
    }

    public function destroyNeed(int $id): RedirectResponse
    {
        $need = DatasetNeed::findOrFail($id);
        if ($need->datasets()->count() > 0) {
            $need->update(['status' => DatasetNeedStatus::INACTIVE]);
            return redirect()->route('admin.kebutuhan.index')->with('success', 'Label di-nonaktifkan karena sudah memiliki sampel video.');
        }

        $need->delete();
        return redirect()->route('admin.kebutuhan.index')->with('success', 'Label predefined berhasil dihapus.');
    }

    public function pengguna(): View
    {
        $users = $this->userService->getAllUsers();
        return view('pages.admin.pengguna.index', compact('users'));
    }

    public function laporan(Request $request): View
    {
        $input = $request->query('category');
        $category = is_string($input) ? SibiTaxonomyService::resolveCategoryId($input) : null;
        $datasets = $this->datasetService->getAllDatasets();
        if ($category !== null) {
            $datasets = $datasets->where('taxonomy_category_id', $category);
        }

        $attempts = \App\Models\InitialValidationAttempt::query()
            ->when($category !== null, fn ($query) => $query->where('category_id', $category))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $approvedCount = Dataset::layeredValidated()->when($category !== null,
            fn ($query) => $query->forCategory($category))->count();
        $reportTime = now();

        $userCount = \App\Models\User::count();
        $needCount = DatasetNeed::query()->when($category !== null,
            fn ($query) => $query->where('category_id', $category))->count();

        return view('pages.admin.laporan.index', compact('datasets', 'category', 'attempts', 'approvedCount', 'reportTime', 'userCount', 'needCount'));
    }

    public function repository(Request $request): View
    {
        $search = trim($request->query('search', ''));
        $category = trim($request->query('category', 'all'));

        $query = Dataset::where(function ($q) {
            $q->where('status', 'validated')
              ->orWhere('status', DatasetStatus::VALIDATED);
        })->with(['user', 'datasetNeed', 'validation', 'validation.validator']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('sign_label', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($category !== 'all' && $category !== '') {
            $query->forCategory($category);
        }

        $datasets = $query->latest()->paginate(15)->withQueryString();

        return view('pages.admin.repository.index', compact('datasets', 'search', 'category'));
    }

    public function destroyRepositoryDataset(int $id): RedirectResponse
    {
        $dataset = Dataset::findOrFail($id);

        if (!empty($dataset->file_path)) {
            $cleanPath = ltrim(str_replace(['public/', 'storage/'], '', $dataset->file_path), '/');
            \Illuminate\Support\Facades\Storage::disk('public')->delete($cleanPath);

            try {
                if (config('filesystems.disks.r2.bucket') && config('filesystems.disks.r2.key')) {
                    \Illuminate\Support\Facades\Storage::disk('r2')->delete($cleanPath);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Gagal menghapus berkas dari Cloudflare R2: " . $e->getMessage());
            }
        }

        \App\Models\Validation::where('dataset_id', $id)->delete();
        $dataset->delete();

        return redirect()->route('admin.repository.index')->with('success', 'Sampel dataset terverifikasi berhasil dihapus dari repository.');
    }
}
