<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentReport extends Model
{
    public const REASONS = [
        'fraud' => 'احتيال أو إعلان وهمي',
        'offensive' => 'محتوى مسيء',
        'prohibited' => 'سلعة أو خدمة ممنوعة',
        'spam' => 'تكرار أو إزعاج',
        'other' => 'سبب آخر',
    ];

    protected $fillable = ['reporter_id', 'reported_user_id', 'listing_id', 'comment_id', 'reason', 'details', 'status'];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class)->withoutGlobalScope('visibleAuthors')->withTrashed();
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class)->withoutGlobalScope('visibleAuthors');
    }
}
