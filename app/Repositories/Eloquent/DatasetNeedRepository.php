<?php

namespace App\Repositories\Eloquent;

use App\Models\DatasetNeed;
use App\Repositories\Contracts\DatasetNeedRepositoryInterface;
use App\Services\SibiTaxonomyService;
use Illuminate\Database\Eloquent\Collection;

class DatasetNeedRepository implements DatasetNeedRepositoryInterface
{
    public function all(): Collection
    {
        $needs = DatasetNeed::with('creator')->get();
        return $this->sortNeedsCollection($needs);
    }

    public function getActiveNeeds(): Collection
    {
        $needs = DatasetNeed::where('status', 'active')
            ->orderBy('id')
            ->get()
            ->filter(fn (DatasetNeed $need) => $need->isSelectableTaxonomyNeed())
            ->unique(fn (DatasetNeed $need) => [
                $need->taxonomy_category_id,
                SibiTaxonomyService::isDynamic($need->taxonomy_category_id) ? null : $need->subcategory,
                $need->title,
            ], true)
            ->values();

        return $this->sortNeedsCollection(new Collection($needs->all()));
    }

    public function create(array $data): DatasetNeed
    {
        return DatasetNeed::create($data);
    }

    protected function sortNeedsCollection(Collection $needs): Collection
    {
        $sortMap = SibiTaxonomyService::sortIndexMap();
        $subOrder = [
            // Legacy fallback order
            'letters' => 1,
            'numbers' => 2,
            'Kata ganti diri' => 1,
            'Kata kerja (kata dasar)' => 2,
            'Kata benda' => 3,
            'Kata sifat' => 4,
        ];

        return $needs->sort(function ($a, $b) use ($sortMap, $subOrder) {
            $keyA = ($a->category_id ?? '') . '|' . ($a->subcategory ?? '') . '|' . $a->title;
            $keyB = ($b->category_id ?? '') . '|' . ($b->subcategory ?? '') . '|' . $b->title;

            $idxA = $sortMap[$keyA] ?? null;
            $idxB = $sortMap[$keyB] ?? null;

            if ($idxA !== null && $idxB !== null) {
                return $idxA <=> $idxB;
            }
            if ($idxA !== null) {
                return -1;
            }
            if ($idxB !== null) {
                return 1;
            }

            $catOrderA = SibiTaxonomyService::categorySortOrder($a->category_id ?: $a->category);
            $catOrderB = SibiTaxonomyService::categorySortOrder($b->category_id ?: $b->category);
            if ($catOrderA !== $catOrderB) {
                return $catOrderA <=> $catOrderB;
            }

            if ($a->category !== $b->category) {
                return strcmp($a->category, $b->category);
            }

            $orderA = $subOrder[$a->subcategory ?? ''] ?? 99;
            $orderB = $subOrder[$b->subcategory ?? ''] ?? 99;
            if ($orderA !== $orderB) {
                return $orderA <=> $orderB;
            }

            return strnatcasecmp($a->title, $b->title);
        })->values();
    }
}
