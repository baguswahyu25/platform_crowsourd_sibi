<?php

namespace App\Models;

use App\Enums\DatasetNeedStatus;
use App\Enums\PriorityLevel;
use App\Services\SibiTaxonomyService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DatasetNeed extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'category',
        'category_id',
        'subcategory',
        'description',
        'current_count',
        'priority',
        'status',
        'created_by',
    ];

    protected $appends = [
        'group_name',
        'taxonomy_category_id',
    ];

    protected function casts(): array
    {
        return [
            'priority' => PriorityLevel::class,
            'status' => DatasetNeedStatus::class,
            'current_count' => 'integer',
        ];
    }

    public function getGroupNameAttribute(): ?string
    {
        return SibiTaxonomyService::groupFor(
            $this->category_id ?: $this->category,
            $this->subcategory,
            $this->title
        );
    }

    public function scopeForTaxonomyLabel($query, string $categoryId, ?string $subcategory, string $label)
    {
        return $query->where('category_id', $categoryId)
            ->where('category', SibiTaxonomyService::categoryName($categoryId))
            ->where('subcategory', $subcategory)
            ->where('title', $label);
    }

    public function getTaxonomyCategoryIdAttribute(): ?string
    {
        return SibiTaxonomyService::resolveCategoryId($this->category_id)
            ?? SibiTaxonomyService::resolveCategoryId($this->category);
    }

    public function isSelectableTaxonomyNeed(): bool
    {
        return SibiTaxonomyService::isCanonicalNeed($this->category, $this->category_id, $this->subcategory, $this->title)
            || SibiTaxonomyService::isDynamicNeed($this->category, $this->category_id, $this->subcategory, $this->title);
    }

    public function scopeForTaxonomyIdentity($query, string $categoryId, ?string $subcategory, string $label)
    {
        if (SibiTaxonomyService::isDynamic($categoryId)) {
            $names = SibiTaxonomyService::storedCategoryNames($categoryId);
            return $query->whereIn('category', $names)
                ->where(fn ($q) => $q->whereNull('category_id')->orWhere('category_id', '')->orWhereIn('category_id', $names))
                ->where(fn ($q) => $q->whereNull('subcategory')->orWhereIn('subcategory', ['', $categoryId]))
                ->whereRaw('LOWER(TRIM(title)) = ?', [mb_strtolower(trim($label))]);
        }

        if ($subcategory === null) {
            return $query->where('category_id', $categoryId)
                ->where('category', SibiTaxonomyService::categoryName($categoryId))
                ->whereNull('subcategory')
                ->whereRaw('LOWER(TRIM(title)) = ?', [mb_strtolower(trim($label))]);
        }

        return $query->where('category_id', $categoryId)
            ->where('category', SibiTaxonomyService::categoryName($categoryId))
            ->whereIn('subcategory', SibiTaxonomyService::subcategoryIdentities($categoryId, $subcategory))
            ->whereRaw('LOWER(TRIM(title)) = ?', [mb_strtolower(trim($label))]);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function datasets()
    {
        return $this->hasMany(Dataset::class);
    }
}
