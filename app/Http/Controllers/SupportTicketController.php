<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Services\SupportTicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function __construct(private SupportTicketService $support)
    {
    }

    public function index(Request $request): View
    {
        $tickets = SupportTicket::where('user_id', $request->user()->id)
            ->latest('last_reply_at')
            ->paginate(10);

        return view('support.index', compact('tickets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(SupportTicketService::createRules(), SupportTicketService::messages());

        if ($this->support->limitReached($request->user())) {
            return back()->withInput()->with('error', $this->support->limitMessage());
        }

        $ticket = $this->support->open($request->user(), $data);

        return redirect()->route('support.show', $ticket->id)
            ->with('success', __('تم فتح تذكرتك بنجاح، وسيصلك إشعار عند رد الإدارة.'));
    }

    public function show(Request $request, int $id): View
    {
        $ticket = $this->support->ownedBy($request->user(), $id)->load('messages');

        return view('support.show', compact('ticket'));
    }

    public function reply(Request $request, int $id): RedirectResponse
    {
        $ticket = $this->support->ownedBy($request->user(), $id);

        if ($ticket->isClosed()) {
            return back()->with('error', __('هذه التذكرة مغلقة. افتح تذكرة جديدة إن احتجت إلى مساعدة.'));
        }

        $data = $request->validate(['body' => 'required|string|min:2|max:3000'], SupportTicketService::messages());
        $this->support->reply($ticket, $request->user(), $data['body']);

        return back()->with('success', __('تم إرسال ردك.'));
    }

    public function close(Request $request, int $id): RedirectResponse
    {
        $this->support->ownedBy($request->user(), $id)->update(['status' => 'closed']);

        return back()->with('success', __('تم إغلاق التذكرة.'));
    }
}
