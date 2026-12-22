<?php

namespace App\Http\Controllers;

use App\Models\InAppNotification;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    private const MAX_UNCLOSED = 5;

    public function index(Request $request): View
    {
        $tickets = SupportTicket::where('user_id', $request->user()->id)
            ->latest('last_reply_at')
            ->paginate(10);

        return view('support.index', compact('tickets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => 'required|string|min:5|max:150',
            'category' => ['required', Rule::in(array_keys(SupportTicket::CATEGORIES))],
            'body' => 'required|string|min:10|max:3000',
        ], [
            'subject.required' => 'يرجى كتابة عنوان التذكرة',
            'subject.min' => 'العنوان قصير جداً',
            'body.required' => 'يرجى كتابة تفاصيل طلبك',
            'body.min' => 'اكتب تفاصيل أكثر (10 أحرف على الأقل)',
        ]);

        $unclosed = SupportTicket::where('user_id', $request->user()->id)
            ->where('status', '!=', 'closed')->count();

        if ($unclosed >= self::MAX_UNCLOSED) {
            return back()->withInput()->with('error', 'لديك ' . self::MAX_UNCLOSED . ' تذاكر مفتوحة. أغلق إحداها أو تابع عليها قبل فتح تذكرة جديدة.');
        }

        $ticket = SupportTicket::create([
            'user_id' => $request->user()->id,
            'subject' => $data['subject'],
            'category' => $data['category'],
            'status' => 'open',
            'last_reply_at' => now(),
        ]);
        $ticket->messages()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);

        $this->notifyAdmins($ticket, 'تذكرة دعم جديدة ' . $ticket->number);

        return redirect()->route('support.show', $ticket->id)
            ->with('success', 'تم فتح تذكرتك بنجاح، وسيصلك إشعار عند رد الإدارة.');
    }

    public function show(Request $request, int $id): View
    {
        $ticket = $this->ownTicket($request, $id)->load('messages');

        return view('support.show', compact('ticket'));
    }

    public function reply(Request $request, int $id): RedirectResponse
    {
        $ticket = $this->ownTicket($request, $id);

        if ($ticket->isClosed()) {
            return back()->with('error', 'هذه التذكرة مغلقة. افتح تذكرة جديدة إن احتجت إلى مساعدة.');
        }

        $data = $request->validate(['body' => 'required|string|min:2|max:3000'], [
            'body.required' => 'يرجى كتابة الرد',
        ]);

        $ticket->messages()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $ticket->update(['status' => 'open', 'last_reply_at' => now()]);

        $this->notifyAdmins($ticket, 'رد جديد على التذكرة ' . $ticket->number);

        return back()->with('success', 'تم إرسال ردك.');
    }

    public function close(Request $request, int $id): RedirectResponse
    {
        $this->ownTicket($request, $id)->update(['status' => 'closed']);

        return back()->with('success', 'تم إغلاق التذكرة.');
    }

    // كل مستخدم يرى تذاكره فقط
    private function ownTicket(Request $request, int $id): SupportTicket
    {
        return SupportTicket::where('user_id', $request->user()->id)->findOrFail($id);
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
