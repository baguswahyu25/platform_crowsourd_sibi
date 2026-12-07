<?php

namespace App\Http\Requests;

use App\Services\SibiTaxonomyService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StoreDatasetNeedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return self::taxonomyRules($this) + ['description' => ['nullable', 'string']];
    }

    public static function taxonomyRules(Request $request): array
    {
        return [
            'title' => [
                'bail', 'required', 'string', 'max:255',
                function ($attribute, $value, $fail) use ($request) {
                    $category = $request->input('category_id');
                    $subcategory = $request->input('subcategory');
                    $group = $request->input('word_group');
                    if ((!is_null($category) && !is_string($category))
                        || (!is_null($subcategory) && !is_string($subcategory))
                        || (!is_null($group) && !is_string($group))) {
                        return;
                    }

                    if (!SibiTaxonomyService::isValidCombination($category, $subcategory, $group, $value)) {
                        $fail('Kombinasi kategori, subkategori, kelompok, dan label tidak sesuai dengan struktur resmi.');
                    }
                },
            ],
            'category_id' => ['required', 'string', Rule::in(array_keys(SibiTaxonomyService::categories()))],
            'subcategory' => ['nullable', 'string', 'max:255'],
            'word_group' => ['nullable', 'string', 'max:255'],
            'priority' => ['required', 'string', 'in:high,medium,low'],
        ];
    }
}
