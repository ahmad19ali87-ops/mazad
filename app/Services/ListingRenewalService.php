<?php

namespace App\Services;

use App\Models\InAppNotification;
use App\Models\Listing;

class ListingRenewalService
{
    public const REMIND_AFTER_DAYS = 30;
    public const HIDE_AFTER_DAYS = 7;

    public function renew(Listing $listing): void
    {
        $listing->status = 'active';
        $listing->is_sold = false;
        $listing->confirmed_at = now();
        $listing->renewal_reminded_at = null;
        $listing->save();
    }

    /** يُشغَّل مرة يومياً. @return array{reminded:int, hidden:int} */
    public function run(): array
    {
        $hidden = 0;
        // الإخفاء لا يحدث إلا بعد تذكير مضى عليه أسبوع كامل
        $this->open()->where('renewal_reminded_at', '<=', now()->subDays(self::HIDE_AFTER_DAYS))
            ->chunkById(100, function ($listings) use (&$hidden) {
                foreach ($listings as $listing) {
                    $listing->status = 'expired';
                    $listing->save();
                    $this->notify($listing, 'أُخفي إعلانك مؤقتاً', 'لم تؤكد أن "' . $listing->title . '" ما زال متاحاً. يمكنك إعادة عرضه بضغطة من «إعلاناتي».');
                    $hidden++;
                }
            });

        $reminded = 0;
        $this->open()->whereNull('renewal_reminded_at')
            ->where('confirmed_at', '<=', now()->subDays(self::REMIND_AFTER_DAYS))
            ->chunkById(100, function ($listings) use (&$reminded) {
                foreach ($listings as $listing) {
                    // استعلام مباشر: التذكير ليس تعديلاً على الإعلان
                    Listing::whereKey($listing->id)->toBase()->update(['renewal_reminded_at' => now()]);
                    $this->notify($listing, 'هل ما زال إعلانك متاحاً؟', 'جدّد "' . $listing->title . '" من «إعلاناتي» خلال 7 أيام، وإلا سيُخفى.');
                    $reminded++;
                }
            });

        return ['reminded' => $reminded, 'hidden' => $hidden];
    }

    // الإعلانات المثبتة تديرها الإدارة فلا تنتهي
    private function open()
    {
        return Listing::query()->withoutGlobalScopes()
            ->where('status', 'active')->where('is_sold', false)->where('is_pinned', false);
    }

    private function notify(Listing $listing, string $title, string $message): void
    {
        InAppNotification::create([
            'user_id' => $listing->user_id,
            'title' => $title,
            'message' => $message,
            'type' => 'listing_renewal',
            'action_url' => '/my-listings',
            'data' => ['listing_id' => $listing->id],
            'is_read' => false,
        ]);
    }
}
