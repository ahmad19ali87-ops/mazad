<?php

namespace App\Models;

use App\Services\PushService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class InAppNotification extends Model
{
    use HasFactory;

    /** الإشعار المفتوح يُحذف بعد هذه المدة. */
    public const KEEP_READ_DAYS = 7;

    public static function pruneRead(): int
    {
        // updated_at هو وقت فتح الإشعار (تعليمه مقروءاً)
        return static::where('is_read', true)->where('updated_at', '<', now()->subDays(self::KEEP_READ_DAYS))->delete();
    }

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type', // new_listing, new_comment, system
        'action_url',
        'data',
        'is_read',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
    ];

    // كل إشعار داخلي يصل أيضاً إلى هاتف صاحبه، بعد حفظه وإرسال الرد للمتصفح
    protected static function booted(): void
    {
        static::created(function (InAppNotification $notification) {
            DB::afterCommit(fn () => defer(fn () => app(PushService::class)->sendToUser(
                (int) $notification->user_id,
                $notification->title,
                $notification->message,
                ['type' => $notification->type, 'action_url' => $notification->action_url],
            )));
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

