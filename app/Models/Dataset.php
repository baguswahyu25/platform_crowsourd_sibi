<?php

namespace App\Models;

use App\Enums\DatasetStatus;
use App\Services\SibiTaxonomyService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Dataset extends Model
{
    use HasFactory;

    protected $attributes = [
        'auto_validation_status' => 'pending',
        'status' => 'pending',
    ];

    protected $appends = [
        'group_name',
    ];

    protected $fillable = [
        'user_id',
        'dataset_need_id',
        'contributor_code',
        'title',
        'category',
        'subcategory',
        'sign_label',
        'description',
        'story_content',
        'file_path',
        'file_type',
        'file_size',
        'video_duration',
        // AUTO VALIDATION
        'brightness_score',
        'brightness_status',
        'blur_score',
        'blur_status',
        'freeze_percentage',
        'freeze_status',
        'video_width',
        'video_height',
        'video_fps',
        'resolution_status',
        'auto_validation_status',
        'validation_message',
        'rejection_reason',
        // OVERALL STATUS
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => DatasetStatus::class,
            'file_size' => 'integer',
            'video_duration' => 'float',
            'brightness_score' => 'float',
            'blur_score' => 'float',
            'freeze_percentage' => 'float',
            'video_width' => 'integer',
            'video_height' => 'integer',
            'video_fps' => 'float',
        ];
    }

    public function getTaxonomyCategoryIdAttribute(): ?string
    {
        return SibiTaxonomyService::resolveCategoryId($this->category);
    }

    public function getCategoryDisplayAttribute(): string
    {
        return SibiTaxonomyService::categoryName($this->category) ?? $this->category;
    }

    public function getSubcategoryDisplayAttribute(): ?string
    {
        return SibiTaxonomyService::isDynamic($this->taxonomy_category_id)
            ? null
            : SibiTaxonomyService::subcategoryName($this->category, $this->subcategory);
    }

    public function scopeForCategory($query, string $category)
    {
        $id = SibiTaxonomyService::resolveCategoryId($category);
        if ($id === null) {
            return $query->where('category', $category);
        }

        return $query->where(function ($filter) use ($id) {
            $filter->whereIn('category', SibiTaxonomyService::storedCategoryNames($id));
            if (SibiTaxonomyService::isDynamic($id)) {
                $filter->orWhere('subcategory', $id);
            }
        });
    }

    public function getGroupNameAttribute(): ?string
    {
        return SibiTaxonomyService::groupFor(
            $this->category,
            $this->subcategory,
            $this->sign_label
        );
    }

    public function getContributorDisplayAttribute(): string
    {
        $code = $this->contributor_code ?? ('Kontributor ' . ($this->user_id ?? 1));
        $userName = $this->user ? $this->user->name : 'Kontributor';
        return "{$code} ({$userName})";
    }

    /**
     * Accessor untuk mendapatkan URL video publik secara dinamis.
     */
    public function getVideoUrlAttribute(): ?string
    {
        if (empty($this->file_path)) {
            return null;
        }

        if (str_starts_with($this->file_path, 'http://') || str_starts_with($this->file_path, 'https://')) {
            return $this->file_path;
        }

        $cleanPath = ltrim(str_replace(['public/', 'storage/'], '', $this->file_path), '/');
        return asset('storage/' . $cleanPath);
    }

    /**
     * Accessor untuk mengecek apakah berkas video fisik tersedia pada storage disk.
     */
    public function getHasVideoAttribute(): bool
    {
        if (empty($this->file_path)) {
            return false;
        }

        if (str_starts_with($this->file_path, 'http://') || str_starts_with($this->file_path, 'https://')) {
            return true;
        }

        $cleanPath = ltrim(str_replace(['public/', 'storage/'], '', $this->file_path), '/');
        return Storage::disk('public')->exists($cleanPath) || file_exists(storage_path('app/public/' . $cleanPath));
    }

    /**
     * Accessor untuk mendapatkan MIME type video yang valid (misal: video/mp4).
     */
    public function getVideoMimeTypeAttribute(): string
    {
        $ext = strtolower($this->file_type ?? 'mp4');
        return match ($ext) {
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            'ogg', 'ogv' => 'video/ogg',
            'mov', 'qt' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
            'mkv' => 'video/x-matroska',
            default => str_contains($ext, '/') ? $ext : 'video/mp4',
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function datasetNeed()
    {
        return $this->belongsTo(DatasetNeed::class);
    }

    public function validation()
    {
        return $this->hasOne(Validation::class)->latestOfMany();
    }

    public function validations()
    {
        return $this->hasMany(Validation::class, 'dataset_id');
    }
}
