<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Subcategory extends Model
{
    use HasFactory;
    use \App\Models\Concerns\HasLocalizedName;

    protected $fillable = [
        'category_id',
        'name_ar',
        'name_en',
        'slug',
        'icon',
        'image',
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

    protected static function booted()
    {
        static::creating(function ($sub) {
            if (empty($sub->slug)) {
                $sub->slug = Str::slug($sub->name_en ?: $sub->name_ar) . '-' . rand(100, 999);
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }
}

