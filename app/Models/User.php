<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'google_id',
        'role',
        'avatar',
        'avatar_url',
        'bio',
        'whatsapp',
        'is_verified',
        'email_verified_at',
        'governorate',
        'remember_contact_info',
        'verification_code',
        'verification_code_expires_at',
        'password_reset_code',
        'password_reset_token',
        'password_reset_expires_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'verification_code',
        'password_reset_code',
        'password_reset_token',
        'email',
        'google_id',
        'badge_verified_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'banned_at' => 'datetime',
            'badge_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'remember_contact_info' => 'boolean',
            'verification_code_expires_at' => 'datetime',
            'password_reset_expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // ترحيب مرة واحدة عند تفعيل الحساب (برمز البريد أو عبر Google)
        static::saved(function (User $user) {
            if (!$user->is_verified || $user->role === 'admin'
                || !($user->wasRecentlyCreated || $user->wasChanged('is_verified'))
                || $user->inAppNotifications()->where('type', 'welcome')->exists()) {
                return;
            }

            InAppNotification::create([
                'user_id' => $user->id,
                'title' => 'أهلاً بك يا ' . $user->name . ' 👋',
                'message' => 'يسعدنا انضمامك إلى صفقه Safqah. أضف إعلانك الأول أو تابع البائعين لتصلك جديد إعلاناتهم.',
                'type' => 'welcome',
                'is_read' => false,
            ]);
        });

        // إيقاف حساب يُخفي إعلاناته فوراً من القوائم المخزنة مؤقتاً
        static::saved(function (User $user) {
            if ($user->wasChanged(['banned_at', 'badge_verified_at'])) {
                Listing::bumpCacheVersion();
            }
        });
    }

    /** العلامة الزرقاء: تمنحها الإدارة فقط، ولا علاقة لها بتأكيد البريد. */
    public function hasBadge(): bool
    {
        return $this->badge_verified_at !== null;
    }

    /**
     * الموقع والتطبيق يعرضان العلامة من حقل is_verified في الـ API،
     * فنرسل فيه حالة العلامة كي تعمل نسخ التطبيق المنشورة دون تحديث.
     */
    public function toArray(): array
    {
        $data = parent::toArray();
        if (array_key_exists('is_verified', $data)) {
            $data['is_verified'] = $this->hasBadge();
        }

        return $data;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    // People who follow this user (when user is seller)
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'seller_id', 'follower_id')->withTimestamps();
    }

    // Sellers that this user follows
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'seller_id')->withTimestamps();
    }

    public function isFollowing(int $sellerId): bool
    {
        return $this->following()->where('seller_id', $sellerId)->exists();
    }

    public function savedListings(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class, 'saved_listings')->withTimestamps();
    }

    public function inAppNotifications(): HasMany
    {
        return $this->hasMany(InAppNotification::class)->latest();
    }
}
