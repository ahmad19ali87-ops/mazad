<?php

namespace App\Models;

use App\Models\Concerns\HidesBlockedAuthors;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use App\Services\SavedSearchService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Listing extends Model
{
    use HasFactory, HidesBlockedAuthors, SoftDeletes;

    /** «جديد/مستعمل» للبيع والشراء فقط، وفي الأقسام التي فعّلتها الإدارة. */
    public const CONDITION_TYPES = ['sale', 'wanted'];

    protected $fillable = [
        'user_id',
        'category_id',
        'subcategory_id',
        'title',
        'slug',
        'description',
        'price',
        'currency',
        'is_negotiable',
        'condition', // 'new' or 'used' (الجديد من القديم)
        'listing_type', // 'sale' (للبيع) or 'wanted' (مطلوب للشراء/للتوظيف)
        'is_sold', // هل بيعت السلعة
        'job_type', // 'vacancy' (مطلوب موظف), 'seeker' (باحث عن عمل)
        'governorate_id',
        'region_id',
        'district_id',
        'district_name',
        'street_address', // تفاصيل العنوان (الشارع، جانب كذا...)
        'specs',
        'phone',
        'whatsapp',
        'allow_comments',
        'terms_accepted',
        'status', // active, pending, sold, rejected
        'is_featured',
        'is_pinned',
        'views_count',
        'likes_count',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_negotiable' => 'boolean',
        'is_sold' => 'boolean',
        'allow_comments' => 'boolean',
        'terms_accepted' => 'boolean',
        'is_featured' => 'boolean',
        'is_pinned' => 'boolean',
        'specs' => 'array',
        'views_count' => 'integer',
        'likes_count' => 'integer',
        'owner_paused' => 'boolean',
        'confirmed_at' => 'datetime',
        'renewal_reminded_at' => 'datetime',
    ];

    /** قيد المراجعة أو مرفوض/مخفي: لا يستطيع صاحبه تغيير حالته. */
    public function isUnderModeration(): bool
    {
        // المنتهي (expired) أخفاه الوقت لا الإدارة، فلصاحبه إعادة عرضه
        if (in_array($this->status, ['active', 'sold', 'expired'], true)) {
            return false;
        }

        return !($this->status === 'pending' && $this->owner_paused);
    }

    /** ظاهر للجمهور، أو لصاحبه وللإدارة. */
    public function isViewableBy(?User $user): bool
    {
        return in_array($this->status, ['active', 'sold'], true)
            || ($user && ($user->id === $this->user_id || $user->isAdmin()));
    }

    /** حذف ملفات الصور وسجلاتها (عند حذف صاحب الإعلان له أو لحسابه). */
    public function purgeImages(): void
    {
        $this->images()->get()->each->deleteWithFile();
    }

    protected static function booted()
    {
        static::saving(function ($listing) {
            // نوع الوظيفة يتبع نوع الإعلان، كي لا يبقى قديماً بعد تغيير النوع
            if ($listing->isDirty('listing_type')) {
                $jobType = ['job_seek' => 'seeker', 'job_offer' => 'vacancy'][$listing->listing_type] ?? null;
                if ($jobType || $listing->exists) {
                    $listing->job_type = $jobType;
                }
            }

            if ($listing->isDirty('status') && $listing->status !== 'pending') {
                $listing->owner_paused = false;
            }
        });

        // أول ظهور للإعلان للجمهور (منشور مباشرة أو بعد اعتماد الإدارة)
        // النشر أو إعادة العرض يبدأ مدة جديدة
        static::saving(function ($listing) {
            if ($listing->status === 'active' && $listing->isDirty('status')) {
                $listing->confirmed_at = now();
                $listing->renewal_reminded_at = null;
            }
        });

        static::saved(function ($listing) {
            self::bumpCacheVersion();

            if ($listing->status === 'active' && ($listing->wasRecentlyCreated || $listing->wasChanged('status'))) {
                DB::afterCommit(fn () => app(SavedSearchService::class)->alert($listing));
            }
        });

        static::deleted(fn () => self::bumpCacheVersion());

        static::creating(function ($listing) {
            if (empty($listing->slug)) {
                $base = Str::slug($listing->title);
                if (empty($base)) {
                    $base = 'item-' . time();
                }
                $listing->slug = $base . '-' . Str::random(6);
            }
        });
    }

    /** يُبطل نتائج قوائم التطبيق المخزنة مؤقتاً عند أي تغيير في الإعلانات. */
    public static function bumpCacheVersion(): void
    {
        Cache::forever('listings_version', (string) Str::uuid());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->orderBy('is_primary', 'desc')->orderBy('sort_order', 'asc');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ListingImage::class)->where('is_primary', true);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->whereNull('parent_id')->where('is_approved', true)->latest();
    }

    public function allComments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_listings')->withTimestamps();
    }

    public function banners(): HasMany
    {
        return $this->hasMany(Banner::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // إعلانات ظاهرة للجمهور: النشطة + المباعة (تبقى ظاهرة بشارة "تم البيع")
    public function scopeVisible($query)
    {
        return $query->whereIn('status', ['active', 'sold']);
    }

    // المباعة في آخر النتائج (يغطي is_sold وحالة sold معاً)
    public function scopeSoldLast($query)
    {
        return $query->orderByRaw("CASE WHEN is_sold = 1 OR status = 'sold' THEN 1 ELSE 0 END");
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public const LOST_FOUND_TYPES = ['lost', 'found'];
    public const LOST_FOUND_CATEGORY = 'lost-found';
    public const TYPES = ['sale', 'wanted', 'rent', 'rent_wanted', 'job_seek', 'job_offer', 'lost', 'found'];

    /** مشاهدة واحدة لكل زائر كل 12 ساعة، ولا تُحتسب مشاهدة صاحب الإعلان. */
    public function recordView(\Illuminate\Http\Request $request, ?User $viewer): void
    {
        if ($viewer && $viewer->id === $this->user_id) {
            return;
        }

        $who = $viewer ? 'u' . $viewer->id : sha1($request->ip() . '|' . $request->userAgent());
        if (!\Illuminate\Support\Facades\Cache::add("viewed:{$this->id}:{$who}", 1, now()->addHours(12))) {
            return;
        }

        // دون تغيير updated_at
        $this->timestamps = false;
        $this->increment('views_count');
        $this->timestamps = true;
    }

    /** المفقودات لا سعر لها. */
    public function hasPrice(): bool
    {
        return !in_array($this->kind, self::LOST_FOUND_TYPES, true);
    }

    /**
     * يُستدعى قبل التحقق: «فقدت/وجدت» خاصّان بقسم المفقودات ولا سعر لهما.
     */
    public static function prepareLostFound(\Illuminate\Http\Request $request, ?self $existing = null): void
    {
        $type = $request->input('listing_type') ?: ($existing?->listing_type ?? 'sale');
        $lostFound = in_array($type, self::LOST_FOUND_TYPES, true);
        $slug = Category::whereKey((int) $request->input('category_id'))->value('slug');

        if ($slug !== null && $lostFound !== ($slug === self::LOST_FOUND_CATEGORY)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'listing_type' => __('«فقدت» و«وجدت» خاصّان بقسم المفقودات، وهذا القسم لا يقبل غيرهما.'),
            ]);
        }

        if ($lostFound) {
            $request->merge(['price' => 0, 'currency' => $request->input('currency') ?: 'SYP', 'is_negotiable' => 0, 'job_type' => null]);
        }
    }

    /** الغرض الفعلي للإعلان (يراعي الإعلانات القديمة التي حُدّدت وظيفتها بـ job_type فقط). */
    public function getKindAttribute(): string
    {
        if (in_array($this->listing_type, ['job_seek', 'job_offer'], true)) {
            return $this->listing_type;
        }

        return match ($this->job_type) {
            'seeker' => 'job_seek',
            'vacancy' => 'job_offer',
            default => $this->listing_type ?: 'sale',
        };
    }

    public function getListingTypeLabelAttribute(): string
    {
        return match ($this->kind) {
            'wanted' => 'مطلوب للشراء',
            'rent' => 'معروض للإيجار',
            'rent_wanted' => 'مطلوب للاستئجار',
            'job_seek' => 'باحث عن وظيفة',
            'job_offer' => 'عرض عمل / وظيفة',
            'lost' => 'مفقود',
            'found' => 'معثور عليه',
            default => 'معروض للبيع',
        };
    }

    /** عبارة إغلاق الإعلان بحسب غرضه (بدل «تم البيع» للجميع). */
    public function getDoneLabelAttribute(): string
    {
        return match ($this->kind) {
            'wanted' => 'تم الشراء',
            'rent' => 'تم التأجير',
            'rent_wanted' => 'تم الاستئجار',
            'job_seek' => 'تم الحصول على عمل',
            'job_offer' => 'تم التوظيف',
            'lost' => 'تم العثور عليه',
            'found' => 'تم التسليم لصاحبه',
            default => 'تم البيع',
        };
    }

    public function hasCondition(): bool
    {
        return in_array($this->kind, self::CONDITION_TYPES, true)
            && ($this->subcategory?->has_condition ?? $this->category?->has_condition ?? true);
    }

    /** فلتر «جديد/مستعمل»: يقتصر على الإعلانات التي لها حالة. */
    public function scopeOfCondition($query, string $condition)
    {
        return $query->where('condition', $condition)
            ->whereNull('job_type')
            ->where(fn ($q) => $q->whereNull('listing_type')->orWhereIn('listing_type', self::CONDITION_TYPES))
            ->where(fn ($q) => $q
                ->whereHas('subcategory', fn ($s) => $s->where('has_condition', true))
                ->orWhere(fn ($q) => $q
                    ->whereDoesntHave('subcategory', fn ($s) => $s->whereNotNull('has_condition'))
                    ->whereDoesntHave('category', fn ($c) => $c->where('has_condition', false))));
    }

    public function getFormattedPriceAttribute(): string
    {
        $symbol = $this->currency === 'USD' ? '$' : 'ل.س';
        return number_format($this->price, 0) . ' ' . $symbol;
    }

    public function getConditionLabelAttribute(): string
    {
        return $this->condition === 'new' ? 'جديد' : 'مستعمل';
    }

    public function getFullAddressAttribute(): string
    {
        $parts = [];
        if ($this->governorate) {
            $parts[] = $this->governorate->name_ar;
        }
        if ($this->region) {
            $parts[] = $this->region->name_ar;
        }
        if ($this->district) {
            $parts[] = $this->district->name_ar;
        } elseif ($this->district_name) {
            $parts[] = $this->district_name;
        }
        if ($this->street_address) {
            $parts[] = $this->street_address;
        }
        return implode(' - ', $parts);
    }
}

