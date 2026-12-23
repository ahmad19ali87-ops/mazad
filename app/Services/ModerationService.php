<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\InAppNotification;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * الإبلاغ والحظر، مشترك بين الموقع وواجهة التطبيق
 */
class ModerationService
{
    public static function reportRules(): array
    {
        return [
            'listing_id' => 'required_without:comment_id|integer',
            'comment_id' => 'nullable|integer',
            'reason' => 'required|in:' . implode(',', array_keys(ContentReport::REASONS)),
            'details' => 'nullable|string|max:1000',
        ];
    }

    public function report(User $reporter, array $data): ContentReport
    {
        $isComment = !empty($data['comment_id']);
        $target = $isComment
            ? Comment::findOrFail($data['comment_id'])
            : Listing::findOrFail($data['listing_id']);

        if ($target->user_id === $reporter->id) {
            throw ValidationException::withMessages(['reason' => __('لا يمكنك الإبلاغ عن محتواك.')]);
        }

        // بلاغ مفتوح واحد لكل مستخدم على نفس المحتوى
        $report = ContentReport::firstOrCreate(
            [
                'reporter_id' => $reporter->id,
                'listing_id' => $isComment ? $target->listing_id : $target->id,
                'comment_id' => $isComment ? $target->id : null,
                'status' => 'open',
            ],
            [
                'reported_user_id' => $target->user_id,
                'reason' => $data['reason'],
                'details' => $data['details'] ?? null,
            ]
        );

        if ($report->wasRecentlyCreated) {
            foreach (User::where('role', 'admin')->pluck('id') as $adminId) {
                InAppNotification::create([
                    'user_id' => $adminId,
                    'title' => 'بلاغ جديد',
                    'message' => ContentReport::REASONS[$report->reason],
                    'type' => 'content_report',
                    'action_url' => '/admin/reports',
                    'is_read' => false,
                ]);
            }
        }

        return $report;
    }

    public function block(User $user, int $blockedId): void
    {
        $blocked = User::findOrFail($blockedId);

        if ($blocked->id === $user->id || $blocked->isAdmin()) {
            throw ValidationException::withMessages(['user' => __('لا يمكن حظر هذا الحساب.')]);
        }

        DB::table('user_blocks')->insertOrIgnore([
            'user_id' => $user->id,
            'blocked_id' => $blocked->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function unblock(User $user, int $blockedId): void
    {
        DB::table('user_blocks')->where(['user_id' => $user->id, 'blocked_id' => $blockedId])->delete();
    }

    public function blockedUsers(User $user)
    {
        return User::whereIn('id', DB::table('user_blocks')->where('user_id', $user->id)->select('blocked_id'))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    // هل حظر صاحبُ الإعلان هذا المستخدمَ؟
    public static function hasBlocked(int $ownerId, int $userId): bool
    {
        return DB::table('user_blocks')->where(['user_id' => $ownerId, 'blocked_id' => $userId])->exists();
    }
}
