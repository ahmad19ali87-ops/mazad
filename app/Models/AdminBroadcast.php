<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminBroadcast extends Model
{
    use HasFactory;

    protected $fillable = [
        'admin_id',
        'title',
        'message',
        'target_audience',
        'send_app',
        'send_email',
        'recipients_count',
        'emails_sent',
        'action_url',
    ];

    protected $casts = [
        'send_app' => 'boolean',
        'send_email' => 'boolean',
        'recipients_count' => 'integer',
        'emails_sent' => 'integer',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
