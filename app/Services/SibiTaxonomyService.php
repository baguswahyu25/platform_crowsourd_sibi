<?php

namespace App\Services;

class SibiTaxonomyService
{
    /**
     * Kembalikan seluruh definisi kategori utama dari config.
     */
    public static function categories(): array
    {
        return config('sibi_dataset.categories', []);
    }

    /**
     * Normalisasi category ID atau nama kategori menjadi canonical category_id ('alphabet', 'word', 'idiom_expression').
     */
    public static function resolveCategoryId(?string $categoryOrId): ?string
    {
        if ($categoryOrId === null || trim($categoryOrId) === '') {
            return null;
        }

        $input = trim($categoryOrId);
        $lower = mb_strtolower($input);
        $categories = self::categories();

        if (isset($categories[$lower])) {
            return $lower;
        }

        foreach ($categories as $id => $cat) {
            $names = [$cat['name'], ...($cat['aliases'] ?? [])];
            if (in_array($lower, array_map('mb_strtolower', $names), true)) {
                return $id;
            }
        }

        return null;
    }

    /**
     * Dapatkan nama kategori resmi dari category_id atau nama kategori.
     */
    public static function categoryName(?string $categoryOrId): ?string
    {
        $id = self::resolveCategoryId($categoryOrId);
        if (!$id) {
            return null;
        }

        return self::categories()[$id]['name'] ?? null;
    }

    /**
     * Cek apakah suatu kategori memiliki subkategori.
     */
    public static function isDynamic(?string $category): bool
    {
        return self::categories()[self::resolveCategoryId($category)]['dynamic'] ?? false;
    }

    public static function storedCategoryNames(string $category): array
    {
        $id = self::resolveCategoryId($category);
        if ($id === null) {
            return [];
        }
        $definition = self::categories()[$id];

        return array_unique([$definition['name'], $id, ...($definition['aliases'] ?? [])]);
    }

    public static function subcategoryName(?string $category, ?string $subcategory): ?string
    {
        $definitions = self::categories()[self::resolveCategoryId($category)]['subcategories'] ?? [];
        foreach ($definitions as $storageName => $definition) {
            if ($subcategory === $storageName || in_array($subcategory, $definition['historical_names'] ?? [], true)) {
                return $definition['display_name'] ?? $storageName;
            }
        }

        return $subcategory;
    }

    public static function subcategoryIdentities(string $categoryId, ?string $subcategory): array
    {
        return [$subcategory, ...(self::categories()[$categoryId]['subcategories'][$subcategory]['historical_names'] ?? [])];
    }

    public static function isDynamicNeed(?string $category, ?string $categoryId, ?string $subcategory, ?string $title): bool
    {
        $id = self::resolveCategoryId($category);
        $providedId = self::resolveCategoryId($categoryId);
        return self::isDynamic($id)
            && ($categoryId === null || $categoryId === '' || $providedId === $id)
            && ($subcategory === null || $subcategory === '' || $subcategory === $id)
            && trim($title ?? '') !== '';
    }

    public static function hasSubcategories(string $categoryId): bool
    {
        $categories = self::categories();
        return (bool) ($categories[$categoryId]['has_subcategories'] ?? false);
    }

    /**
     * Ambil daftar nama subkategori resmi untuk kategori tertentu.
     */
    public static function subcategoriesFor(string $categoryId): array
    {
        $categories = self::categories();
        if (!isset($categories[$categoryId]['subcategories'])) {
            return [];
        }

        return array_keys($categories[$categoryId]['subcategories']);
    }

    /**
     * Ambil daftar nama kelompok untuk kategori & subkategori tertentu (hanya Kata -> Kata Benda).
     */
    public static function groupsFor(?string $categoryOrId, ?string $subcategory): array
    {
        $categoryId = self::resolveCategoryId($categoryOrId);
        if (!$categoryId || !$subcategory) {
            return [];
        }

        $categories = self::categories();
        $subData = $categories[$categoryId]['subcategories'][$subcategory] ?? null;
        if (!$subData || empty($subData['groups'])) {
            return [];
        }

        return array_keys($subData['groups']);
    }

    /**
     * Ambil daftar label resmi berdasarkan kategori, subkategori, dan kelompok (opsional).
     */
    public static function labelsFor(?string $categoryOrId, ?string $subcategory = null, ?string $group = null): array
    {
        $categoryId = self::resolveCategoryId($categoryOrId);
        if (!$categoryId) {
            return [];
        }

        $cat = self::categories()[$categoryId] ?? null;
        if (!$cat) {
            return [];
        }

        if (!($cat['has_subcategories'] ?? false)) {
            return array_map('strval', $cat['labels'] ?? []);
        }

        if (!$subcategory || !isset($cat['subcategories'][$subcategory])) {
            return [];
        }

        $subData = $cat['subcategories'][$subcategory];
        if (!empty($subData['groups'])) {
            if ($group !== null && $group !== '') {
                return array_map('strval', $subData['groups'][$group] ?? []);
            }

            $all = [];
            foreach ($subData['groups'] as $groupLabels) {
                foreach ($groupLabels as $lbl) {
                    $all[] = (string) $lbl;
                }
            }
            return $all;
        }

        return array_map('strval', $subData['labels'] ?? []);
    }

    /**
     * Tentukan nama kelompok turunan untuk suatu label (khusus Kata -> Kata Benda).
     */
    public static function groupFor(?string $categoryOrId, ?string $subcategory, ?string $label): ?string
    {
        $categoryId = self::resolveCategoryId($categoryOrId);
        if ($categoryId !== 'word' || $subcategory !== 'Kata Benda' || $label === null || $label === '') {
            return null;
        }

        $groups = self::categories()['word']['subcategories']['Kata Benda']['groups'] ?? [];
        foreach ($groups as $groupName => $labels) {
            if (in_array((string) $label, array_map('strval', $labels), true)) {
                return $groupName;
            }
        }

        return null;
    }

    /**
     * Validasi ketat apakah kombinasi kategori, subkategori, kelompok, dan label valid sesuai master resmi.
     */
    public static function isValidCombination(?string $categoryOrId, ?string $subcategory, ?string $group, ?string $label): bool
    {
        $categoryId = self::resolveCategoryId($categoryOrId);
        if (!$categoryId || $label === null || trim($label) === '') {
            return false;
        }

        $label = trim($label);
        $cat = self::categories()[$categoryId];

        if (!($cat['has_subcategories'] ?? false)) {
            if (($subcategory !== null && $subcategory !== '') || ($group !== null && $group !== '')) {
                return false;
            }

            return ($cat['dynamic'] ?? false)
                || in_array($label, array_map('strval', $cat['labels'] ?? []), true);
        }

        if (empty($subcategory) || !isset($cat['subcategories'][$subcategory])) {
            return false;
        }

        $subData = $cat['subcategories'][$subcategory];
        if (!empty($subData['groups'])) {
            $expectedGroup = self::groupFor($categoryId, $subcategory, $label);
            return $expectedGroup !== null && $group === $expectedGroup;
        }

        if ($group !== null && $group !== '') {
            return false;
        }

        return in_array($label, array_map('strval', $subData['labels'] ?? []), true);
    }

    /**
     * Kembalikan seluruh 144 item master dalam format datar untuk Seeder.
     */
    public static function allCanonicalItems(): array
    {
        $items = [];

        foreach (self::categories() as $catId => $cat) {
            if (!($cat['has_subcategories'] ?? false)) {
                foreach ($cat['labels'] ?? [] as $label) {
                    $items[] = [
                        'category_id' => $catId,
                        'category' => $cat['name'],
                        'subcategory' => null,
                        'group' => null,
                        'title' => (string) $label,
                        'priority' => $cat['default_priority'] ?? 'medium',
                    ];
                }
                continue;
            }

            foreach ($cat['subcategories'] as $subName => $subData) {
                $priority = $subData['priority'] ?? ($cat['default_priority'] ?? 'high');
                if (!empty($subData['groups'])) {
                    foreach ($subData['groups'] as $groupName => $groupLabels) {
                        foreach ($groupLabels as $label) {
                            $items[] = [
                                'category_id' => $catId,
                                'category' => $cat['name'],
                                'subcategory' => $subName,
                                'group' => $groupName,
                                'title' => (string) $label,
                                'priority' => $priority,
                            ];
                        }
                    }
                } else {
                    foreach ($subData['labels'] as $label) {
                        $items[] = [
                            'category_id' => $catId,
                            'category' => $cat['name'],
                            'subcategory' => $subName,
                            'group' => null,
                            'title' => (string) $label,
                            'priority' => $priority,
                        ];
                    }
                }
            }
        }

        return $items;
    }

    /**
     * Cek apakah tuple (category, category_id, subcategory, title) adalah bagian dari master resmi aktif.
     */
    public static function isCanonicalNeed(?string $category, ?string $categoryId, ?string $subcategory, ?string $title): bool
    {
        return $categoryId !== null
            && isset(self::categories()[$categoryId])
            && !self::isDynamic($categoryId)
            && $category === self::categoryName($categoryId)
            && $title !== null
            && $title === trim($title)
            && self::isValidCombination($categoryId, $subcategory, self::groupFor($categoryId, $subcategory, $title), $title);
    }

    /**
     * Struktur tree ringkas untuk dependent dropdown JS/Alpine.js.
     */
    public static function frontendTree(): array
    {
        $tree = [];

        foreach (self::categories() as $catId => $cat) {
            $entry = [
                'id' => $catId,
                'name' => $cat['name'],
                'display_label' => $cat['display_label'],
                'dynamic' => $cat['dynamic'] ?? false,
                'has_subcategories' => (bool) ($cat['has_subcategories'] ?? false),
                'subcategories' => [],
                'labels' => [],
            ];

            if (!($cat['has_subcategories'] ?? false)) {
                $entry['labels'] = array_map('strval', $cat['labels'] ?? []);
            } else {
                foreach ($cat['subcategories'] as $subName => $subData) {
                    $subEntry = [
                        'name' => $subData['display_name'] ?? $subName,
                        'has_groups' => !empty($subData['groups']),
                        'groups' => [],
                        'labels' => [],
                    ];

                    if (!empty($subData['groups'])) {
                        foreach ($subData['groups'] as $groupName => $groupLabels) {
                            $subEntry['groups'][$groupName] = array_map('strval', $groupLabels);
                        }
                    } else {
                        $subEntry['labels'] = array_map('strval', $subData['labels'] ?? []);
                    }

                    $entry['subcategories'][$subName] = $subEntry;
                }
            }

            $tree[$catId] = $entry;
        }

        return $tree;
    }

    /**
     * Peta indeks urutan resmi setiap label untuk sorting yang konsisten.
     */
    public static function sortIndexMap(): array
    {
        static $map = null;
        if ($map !== null) {
            return $map;
        }

        $map = [];
        foreach (self::allCanonicalItems() as $idx => $item) {
            $key = ($item['category_id'] ?? '') . '|' . ($item['subcategory'] ?? '') . '|' . $item['title'];
            $map[$key] = $idx;
        }

        return $map;
    }

    /**
     * Urutan kategori utama untuk sorting koleksi DatasetNeed.
     */
    public static function categorySortOrder(?string $categoryOrId): int
    {
        $id = self::resolveCategoryId($categoryOrId);
        return match ($id) {
            'alphabet' => 1,
            'word' => 2,
            'idiom_expression' => 3,
            default => 99,
        };
    }

    /**
     * Format deskripsi standar untuk suatu master DatasetNeed.
     */
    public static function defaultDescription(array $item): string
    {
        $cat = $item['category'];
        $sub = $item['subcategory'] ?? null;
        $group = $item['group'] ?? null;
        $title = $item['title'];

        if ($group) {
            return "Video Bahasa Isyarat Indonesia kategori {$cat} ({$sub} - {$group}) untuk label \"{$title}\".";
        }
        if ($sub) {
            return "Video Bahasa Isyarat Indonesia kategori {$cat} ({$sub}) untuk label \"{$title}\".";
        }

        return "Video Bahasa Isyarat Indonesia kategori {$cat} untuk label \"{$title}\".";
    }
}
