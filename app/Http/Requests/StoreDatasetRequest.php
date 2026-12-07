<?php

namespace App\Http\Requests;

use App\Services\SibiTaxonomyService;
use Illuminate\Foundation\Http\FormRequest;

class StoreDatasetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = $this->input('category_id') ?? $this->input('category');
        $id = is_string($category) ? SibiTaxonomyService::resolveCategoryId($category) : null;

        return self::taxonomyRules($id) + [
            'category_id' => ['nullable', 'string'],
            'category' => ['required', 'string'],
            'dataset_file' => ['required', 'file', 'mimes:mp4,mov,avi,mkv,webm', 'max:10240'],
        ];
    }

    public static function taxonomyRules(?string $categoryId): array
    {
        $rules = [
            'dataset_need_id' => ['nullable', 'integer', 'min:1'],
            'subcategory' => ['nullable', 'string', 'max:255'],
            'word_group' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sign_label' => ['required', 'string', 'max:100'],
        ];

        return match ($categoryId) {
            'sentence' => array_replace($rules, [
                'sign_label' => ['nullable', 'string', 'max:255'],
                'sentence_content' => ['required', 'string'],
            ]),
            'short_story' => array_replace($rules, [
                'sign_label' => ['required', 'string', 'max:255'],
                'title' => ['required', 'string', 'max:255'],
                'story_content' => ['required', 'string'],
            ]),
            default => $rules,
        };
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (!SibiTaxonomyService::isValidCombination(
                $this->input('category_id') ?? $this->input('category'),
                $this->input('subcategory'),
                $this->input('word_group'),
                $this->input('sign_label') ?? (SibiTaxonomyService::resolveCategoryId($this->input('category_id') ?? $this->input('category')) === 'sentence'
                    && mb_strlen($this->input('sentence_content', '')) <= 255 ? $this->input('sentence_content') : null)
            )) {
                $validator->errors()->add('sign_label', 'Kombinasi kategori, subkategori, kelompok, dan label SIBI tidak valid.');
            }
        });
    }
}
