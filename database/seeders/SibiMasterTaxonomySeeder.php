<?php

namespace Database\Seeders;

use App\Enums\DatasetNeedStatus;
use App\Enums\PriorityLevel;
use App\Enums\UserRole;
use App\Models\DatasetNeed;
use App\Models\User;
use App\Services\SibiTaxonomyService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SibiMasterTaxonomySeeder extends Seeder
{
    public function plan(Collection $needs): array
    {
        $plan = [
            'add' => [],
            'canonical' => [],
            'dynamic' => [],
            'historical_aliases' => [],
            'conflicts' => [],
            'legacy' => [],
            'deactivation_candidates' => [],
        ];

        foreach ($needs as $need) {
            $id = $need->taxonomy_category_id;
            $row = ['id' => $need->id, 'category' => $need->category, 'subcategory' => $need->subcategory, 'title' => $need->title, 'status' => $need->status->value];
            if (SibiTaxonomyService::isCanonicalNeed($need->category, $need->category_id, $need->subcategory, $need->title)) {
                $plan['canonical'][] = $row;
            } elseif (SibiTaxonomyService::isDynamicNeed($need->category, $need->category_id, $need->subcategory, $need->title)) {
                $plan['dynamic'][] = $row;
                if ($need->category !== SibiTaxonomyService::categoryName($id) || $need->category_id !== $id || $need->subcategory !== null) {
                    $plan['historical_aliases'][] = $row;
                }
            } elseif (SibiTaxonomyService::isDynamic($id) || SibiTaxonomyService::isDynamic($need->category)) {
                $plan['conflicts'][] = ['historical_need' => $row];
            } else {
                $plan['legacy'][$need->id] = $row;
            }
        }

        foreach (SibiTaxonomyService::allCanonicalItems() as $item) {
            $matches = $needs->filter(fn (DatasetNeed $need) =>
                $need->category === $item['category']
                && $need->category_id === $item['category_id']
                && in_array($need->subcategory, SibiTaxonomyService::subcategoryIdentities($item['category_id'], $item['subcategory']), true)
                && mb_strtolower(trim($need->title)) === mb_strtolower($item['title'])
            );
            if ($matches->isEmpty()) {
                $plan['add'][] = $item;
                continue;
            }

            $canonical = $matches->filter(fn (DatasetNeed $need) => $need->subcategory === $item['subcategory'] && $need->title === $item['title']);
            if ($matches->count() > 1 || $canonical->isEmpty()) {
                $plan['conflicts'][] = ['official' => $item, 'need_ids' => $matches->pluck('id')->all()];
                foreach ($matches as $need) {
                    unset($plan['legacy'][$need->id]);
                }
            }
        }

        $plan['legacy'] = array_values($plan['legacy']);
        $plan['deactivation_candidates'] = array_values(array_filter(
            $plan['legacy'],
            fn (array $row) => $row['status'] !== DatasetNeedStatus::INACTIVE->value,
        ));

        return $plan;
    }

    public function run(): void
    {
        DB::transaction(function () {
            $adminId = User::where('role', UserRole::ADMIN->value)->value('id')
                ?? User::query()->orderBy('id')->value('id');

            $plan = $this->plan(DatasetNeed::query()->get());
            foreach ($plan['add'] as $item) {
                $priority = match ($item['priority'] ?? 'high') {
                    'medium' => PriorityLevel::MEDIUM,
                    'low' => PriorityLevel::LOW,
                    default => PriorityLevel::HIGH,
                };

                DatasetNeed::create([
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'category_id' => $item['category_id'],
                    'subcategory' => $item['subcategory'],
                    'description' => SibiTaxonomyService::defaultDescription($item),
                    'current_count' => 0,
                    'priority' => $priority,
                    'status' => DatasetNeedStatus::ACTIVE,
                    'created_by' => $adminId,
                ]);
            }
        });
    }
}
