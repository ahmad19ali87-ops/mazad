<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InAppNotification;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSupportController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $query = SupportTicket::with('user');

        if (array_key_exists((string) $status, SupportTicket::STATUSES)) {
            $query->where('status', $status);
        }

        // التي تنتظر الرد أولاً
        $tickets = $query->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'answered' THEN 1 ELSE 2 END")
            ->latest('last_reply_at')
            ->paginate(20)
            ->withQueryString();

        $counts = SupportTicket::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.support.index', compact('tickets', 'counts', 'status'));
    }

    public function show(int $id): View
    {
        $ticket = SupportTicket::with(['user', 'messages'])->findOrFail($id);

        return view('admin.support.show', compact('ticket'));
    }

    public function reply(Request $request, int $id): RedirectResponse
    {
        $ticket = SupportTicket::findOrFail($id);
        $data = $request->validate([
            'body' => 'required|string|min:2|max:3000',
            'close' => 'nullable|boolean',
        ], ['body.required' => 'يرجى كتابة الرد']);

        $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'is_admin' => true,
            'body' => $data['body'],
        ]);
        $ticket->update([
            'status' => $request->boolean('close') ? 'closed' : 'answered',
            'last_reply_at' => now(),
        ]);

        $this->notifyOwner($ticket, 'رد من إدارة صفقه على تذكرتك ' . $ticket->number);

        return back()->with('success', $ticket->isClosed() ? 'تم إرسال الرد وإغلاق التذكرة.' : 'تم إرسال الرد وإشعار المستخدم.');
    }

    public function status(Request $request, int $id): RedirectResponse
    {
        $request->validate(['status' => 'required|in:open,closed']);
        $ticket = SupportTicket::findOrFail($id);
        $ticket->update(['status' => $request->status]);

        if ($ticket->isClosed()) {
            $this->notifyOwner($ticket, 'تم إغلاق تذكرتك ' . $ticket->number);
        }

        return back()->with('success', $ticket->isClosed() ? 'تم إغلاق التذكرة.' : 'تمت إعادة فتح التذكرة.');
    }

    private function notifyOwner(SupportTicket $ticket, string $title): void
    {
        InAppNotification::create([
            'user_id' => $ticket->user_id,
            'title' => $title,
            'message' => $ticket->subject,
            'type' => 'support_ticket',
            'action_url' => '/support/' . $ticket->id,
            'is_read' => false,
        ]);
    }
}
