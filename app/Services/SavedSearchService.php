<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\InAppNotification;
use App\Models\Listing;
use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SavedSearchService
{
    public static function rules(): array
    {
        return [
            'q' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer|exists:categories,id',
            'governorate_id' => 'nullable|integer|exists:governorates,id',
            'listing_type' => ['nullable', Rule::in(SavedSearch::TYPES)],
        ];
    }

    public function save(User $user, array $input): SavedSearch
    {
        $criteria = [
            'q' => trim(strip_tags($input['q'] ?? '')) ?: null,
            'category_id' => $input['category_id'] ?? null,
            'governorate_id' => $input['governorate_id'] ?? null,
            'listing_type' => $input['listing_type'] ?? null,
        ];

        if (!array_filter($criteria)) {
            throw ValidationException::withMessages(['q' => __('اكتب كلمة بحث أو اختر قسماً أو محافظة أولاً.')]);
        }

        $existing = SavedSearch::where('user_id', $user->id)->where($criteria)->first();
        if ($existing) {
            return $existing;
        }

        if (SavedSearch::where('user_id', $user->id)->count() >= SavedSearch::LIMIT) {
            throw ValidationException::withMessages(['q' => __('وصلت إلى الحد الأقصى (10 تنبيهات). احذف واحداً أولاً.')]);
        }

        return SavedSearch::create($criteria + ['user_id' => $user->id]);
    }

    /** يُنبّه أصحاب عمليات البحث المطابقة مرة واحدة عند أول ظهور للإعلان. */
    public function alert(Listing $listing): void
    {
        try {
            // الحجز قبل الإرسال يمنع تكرار التنبيه عند إعادة الاعتماد
            $claimed = DB::table('listings')->where('id', $listing->id)->whereNull('search_alerted_at')
                ->update(['search_alerted_at' => now()]);

            if (!$claimed || User::whereKey($listing->user_id)->whereNotNull('banned_at')->exists()) {
                return;
            }

            $text = $this->normalize($listing->title . ' ' . $listing->description);

            $searches = SavedSearch::query()
                ->where('user_id', '!=', $listing->user_id)
                ->where(fn ($q) => $q->whereNull('category_id')->orWhere('category_id', $listing->category_id))
                ->where(fn ($q) => $q->whereNull('governorate_id')->orWhere('governorate_id', $listing->governorate_id))
                ->where(fn ($q) => $q->whereNull('listing_type')->orWhere('listing_type', $listing->listing_type ?: 'sale'))
                // من حظر صاحب الإعلان لا يُنبَّه، ومتابعوه يصلهم إشعار المتابعة أصلاً
                ->whereNotIn('user_id', DB::table('user_blocks')->where('blocked_id', $listing->user_id)->select('user_id'))
                ->whereNotIn('user_id', DB::table('follows')->where('seller_id', $listing->user_id)->select('follower_id'))
                ->get();

            $users = $searches
                ->filter(fn (SavedSearch $s) => !$s->q || str_contains($text, $this->normalize($s->q)))
                ->pluck('user_id')->unique();

            foreach ($users as $userId) {
                InAppNotification::create([
                    'user_id' => $userId,
                    'title' => 'إعلان جديد يطابق بحثك 🔔',
                    'message' => $listing->title,
                    'type' => 'saved_search',
                    'action_url' => '/listings/' . $listing->slug,
                    'data' => ['listing_id' => $listing->id, 'slug' => $listing->slug],
                    'is_read' => false,
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('Saved search alert failed: ' . $e->getMessage());
        }
    }

    /** يوحّد أشكال الحروف العربية الشائعة حتى يطابق «سياره» كلمة «سيارة». */
    private function normalize(string $text): string
    {
        return strtr(mb_strtolower($text), ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']);
    }
}
