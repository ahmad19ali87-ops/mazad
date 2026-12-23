<?php

namespace App\Services;

use App\Models\InAppNotification;
use App\Models\SupportTicket;
use App\Models\User;

/**
 * منطق تذاكر الدعم المشترك بين الموقع وواجهة التطبيق
 */
class SupportTicketService
{
    public const MAX_UNCLOSED = 5;

    public static function createRules(): array
    {
        return [
            'subject' => 'required|string|min:5|max:150',
            'category' => 'required|in:' . implode(',', array_keys(SupportTicket::CATEGORIES)),
            'body' => 'required|string|min:10|max:3000',
        ];
    }

    public static function messages(): array
    {
        return [
            'subject.required' => __('يرجى كتابة عنوان التذكرة'),
            'subject.min' => __('العنوان قصير جداً'),
            'body.required' => __('يرجى كتابة التفاصيل'),
            'body.min' => __('النص قصير جداً، اكتب تفاصيل أكثر'),
        ];
    }

    public function limitMessage(): string
    {
        return __('لديك :count تذاكر مفتوحة. أغلق إحداها أو تابع عليها قبل فتح تذكرة جديدة.', ['count' => self::MAX_UNCLOSED]);
    }

    public function limitReached(User $user): bool
    {
        return SupportTicket::where('user_id', $user->id)->where('status', '!=', 'closed')->count() >= self::MAX_UNCLOSED;
    }

    // كل مستخدم يصل إلى تذاكره فقط
    public function ownedBy(User $user, int $id): SupportTicket
    {
        return SupportTicket::where('user_id', $user->id)->findOrFail($id);
    }

    public function open(User $user, array $data): SupportTicket
    {
        $ticket = SupportTicket::create([
            'user_id' => $user->id,
            'subject' => $data['subject'],
            'category' => $data['category'],
            'status' => 'open',
            'last_reply_at' => now(),
        ]);
        $ticket->messages()->create(['user_id' => $user->id, 'body' => $data['body']]);
        $this->notifyAdmins($ticket, 'تذكرة دعم جديدة ' . $ticket->number);

        return $ticket;
    }

    public function reply(SupportTicket $ticket, User $user, string $body): void
    {
        $ticket->messages()->create(['user_id' => $user->id, 'body' => $body]);
        $ticket->update(['status' => 'open', 'last_reply_at' => now()]);
        $this->notifyAdmins($ticket, 'رد جديد على التذكرة ' . $ticket->number);
    }

    private function notifyAdmins(SupportTicket $ticket, string $title): void
    {
        foreach (User::where('role', 'admin')->pluck('id') as $adminId) {
            InAppNotification::create([
                'user_id' => $adminId,
                'title' => $title,
                'message' => $ticket->subject,
                'type' => 'support_ticket',
                'action_url' => '/admin/support/' . $ticket->id,
                'is_read' => false,
            ]);
        }
    }
}
