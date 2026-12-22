<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\SupportTicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiSupportController extends Controller
{
    public function __construct(private SupportTicketService $support)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $tickets = SupportTicket::where('user_id', $request->user()->id)
            ->latest('last_reply_at')
            ->take(50)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $tickets->map(fn (SupportTicket $t) => $this->present($t)),
            'categories' => SupportTicket::CATEGORIES,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(SupportTicketService::createRules(), SupportTicketService::messages());

        if ($this->support->limitReached($request->user())) {
            return response()->json(['success' => false, 'message' => $this->support->limitMessage()], 422);
        }

        $ticket = $this->support->open($request->user(), $data);

        return response()->json(['success' => true, 'data' => $this->present($ticket, true)], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $ticket = $this->support->ownedBy($request->user(), $id);

        return response()->json(['success' => true, 'data' => $this->present($ticket, true)]);
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $ticket = $this->support->ownedBy($request->user(), $id);

        if ($ticket->isClosed()) {
            return response()->json(['success' => false, 'message' => 'هذه التذكرة مغلقة.'], 422);
        }

        $data = $request->validate(['body' => 'required|string|min:2|max:3000'], SupportTicketService::messages());
        $this->support->reply($ticket, $request->user(), $data['body']);

        return response()->json(['success' => true, 'data' => $this->present($ticket, true)]);
    }

    public function close(Request $request, int $id): JsonResponse
    {
        $ticket = $this->support->ownedBy($request->user(), $id);
        $ticket->update(['status' => 'closed']);

        return response()->json(['success' => true, 'data' => $this->present($ticket, true)]);
    }

    private function present(SupportTicket $ticket, bool $withMessages = false): array
    {
        $data = [
            'id' => $ticket->id,
            'number' => $ticket->number,
            'subject' => $ticket->subject,
            'category' => SupportTicket::CATEGORIES[$ticket->category] ?? 'أمر آخر',
            'status' => $ticket->status,
            'status_label' => SupportTicket::STATUSES[$ticket->status]['label'],
            'last_reply_at' => $ticket->last_reply_at?->toIso8601String(),
        ];

        if ($withMessages) {
            $data['messages'] = $ticket->messages()->get()->map(fn ($m) => [
                'id' => $m->id,
                'body' => $m->body,
                'is_admin' => $m->is_admin,
                'created_at' => $m->created_at->toIso8601String(),
            ]);
        }

        return $data;
    }
}
