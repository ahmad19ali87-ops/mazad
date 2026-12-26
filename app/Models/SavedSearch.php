<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedSearch extends Model
{
    public const LIMIT = 10;
    public const TYPES = ['sale', 'wanted', 'rent', 'rent_wanted', 'job_seek', 'job_offer'];

    protected $fillable = ['user_id', 'q', 'category_id', 'governorate_id', 'listing_type'];

    protected $appends = ['label'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function getLabelAttribute(): string
    {
        return implode(' • ', array_filter([
            $this->q ? '«' . $this->q . '»' : null,
            $this->category?->local_name,
            $this->governorate?->local_name,
            $this->listing_type ? __((new Listing(['listing_type' => $this->listing_type]))->listing_type_label) : null,
        ]));
    }
}
