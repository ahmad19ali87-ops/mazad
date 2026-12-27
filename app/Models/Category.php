<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;
    use \App\Models\Concerns\HasLocalizedName;

    protected $fillable = [
        'name_ar',
        'name_en',
        'slug',
        'icon',
        'image',
        'description',
        'sort_order',
        'is_active',
        'has_condition',
        'fields',
        'title_hint',
        'desc_hint',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'has_condition' => 'boolean',
        'fields' => 'array',
        'sort_order' => 'integer',
    ];

    protected $appends = [
        'image_url',
    ];

    protected static function booted()
    {
        static::creating(function ($category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name_en ?: $category->name_ar) . '-' . rand(100, 999);
            }
        });
    }

    public function getImageUrlAttribute(): string
    {
        if (!empty($this->image)) {
            if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
                return $this->image;
            }
            return Storage::disk('public')->url($this->image);
        }

        // High-quality curated images for seeded & default categories
        return match ($this->slug) {
            'cars-vehicles' => 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=600&q=80',
            'real-estate' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=600&q=80',
            'electronics' => 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=600&q=80',
            'furniture-decor' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=600&q=80',
            'fashion-beauty' => 'https://images.unsplash.com/photo-1445205170230-053b83016050?auto=format&fit=crop&w=600&q=80',
            'services-jobs' => 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=600&q=80',
            'jobs-employment' => 'https://images.unsplash.com/photo-1521737711867-e3b97375f902?auto=format&fit=crop&w=600&q=80',
            'animals-pets' => 'https://images.unsplash.com/photo-1450778869180-41d0601e046e?auto=format&fit=crop&w=600&q=80',
            'industrial-construction' => 'https://images.unsplash.com/photo-1504917595217-d4dc5ebe6122?auto=format&fit=crop&w=600&q=80',
            default => 'https://images.unsplash.com/photo-1472851294608-062f824d29cc?auto=format&fit=crop&w=600&q=80',
        };
    }

    public function subcategories(): HasMany
    {
        return $this->hasMany(Subcategory::class)->orderBy('sort_order')->orderBy('id');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }
}
