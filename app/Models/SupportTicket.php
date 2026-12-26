<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    public const CATEGORIES = [
        'account' => 'الحساب وتسجيل الدخول',
        'listing' => 'إعلاناتي',
        'verification' => 'طلب توثيق الحساب',
        'report' => 'بلاغ عن إعلان أو مستخدم',
        'suggestion' => 'اقتراح',
        'other' => 'أمر آخر',
    ];

    public const STATUSES = [
        'open' => ['label' => 'بانتظار الرد', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
        'answered' => ['label' => 'تم الرد', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
        'closed' => ['label' => 'مغلقة', 'class' => 'bg-slate-200 text-slate-600 border-slate-300'],
    ];

    protected $fillable = ['user_id', 'subject', 'category', 'status', 'last_reply_at'];

    protected $casts = ['last_reply_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class, 'ticket_id')->orderBy('id');
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function getNumberAttribute(): string
    {
        return '#' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
