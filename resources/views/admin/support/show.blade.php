@extends('layouts.admin')

@section('title', 'تذكرة ' . $ticket->number)

@section('content')
<div class="max-w-3xl mx-auto">
    <a href="{{ route('admin.support.index') }}" class="text-xs font-bold text-amber-400 hover:underline"><i class="fa-solid fa-arrow-right"></i> كل التذاكر</a>

    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 mt-3 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="font-black text-white break-words">{{ $ticket->subject }}</h1>
            <p class="text-xs text-slate-400 mt-1"><span dir="ltr">{{ $ticket->number }}</span> • {{ \App\Models\SupportTicket::CATEGORIES[$ticket->category] ?? 'أمر آخر' }}</p>
            <p class="text-xs text-slate-400 mt-1">{{ $ticket->user?->name }} • <span dir="ltr">{{ $ticket->user?->email }}</span> @if($ticket->user?->phone) • <span dir="ltr">{{ $ticket->user->phone }}</span> @endif</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-[11px] font-bold border rounded-full px-2.5 py-1 {{ \App\Models\SupportTicket::STATUSES[$ticket->status]['class'] }}">{{ \App\Models\SupportTicket::STATUSES[$ticket->status]['label'] }}</span>
            <form method="POST" action="{{ route('admin.support.status', $ticket->id) }}">
                @csrf
                <input type="hidden" name="status" value="{{ $ticket->isClosed() ? 'open' : 'closed' }}">
                <button class="text-xs font-bold rounded-lg px-3 py-1.5 text-white {{ $ticket->isClosed() ? 'bg-emerald-600' : 'bg-rose-700' }}">{{ $ticket->isClosed() ? 'إعادة فتح' : 'إغلاق التذكرة' }}</button>
            </form>
        </div>
    </div>

    @if($ticket->user)
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-300">
                إعلانات نشطة: <b>{{ \App\Models\Listing::where('user_id', $ticket->user->id)->where('status', 'active')->count() }}</b>
                • مبيعة: <b>{{ \App\Models\Listing::where('user_id', $ticket->user->id)->where('status', 'sold')->count() }}</b>
                • مسجل منذ {{ $ticket->user->created_at?->format('Y-m-d') }}
            </p>
            <form method="POST" action="{{ route('admin.users.verify', $ticket->user->id) }}" onsubmit="return confirm('تغيير حالة توثيق هذا المستخدم؟');">
                @csrf
                <button class="text-xs font-bold rounded-lg px-3 py-1.5 text-white {{ $ticket->user->hasBadge() ? 'bg-slate-700' : 'bg-blue-600' }}">
                    <i class="fa-solid fa-circle-check"></i> {{ $ticket->user->hasBadge() ? 'سحب التوثيق' : 'منح التوثيق' }}
                </button>
            </form>
        </div>
    @endif

    @include('support.messages', ['ownerName' => $ticket->user?->name ?? 'المستخدم'])

    <form method="POST" action="{{ route('admin.support.reply', $ticket->id) }}" class="mt-6 bg-slate-900 border border-slate-800 rounded-2xl p-4">
        @csrf
        <textarea name="body" rows="4" required maxlength="3000" aria-label="رد الإدارة" class="w-full bg-slate-950 text-white border border-slate-700 rounded-xl px-3 py-2.5 text-sm" placeholder="اكتب رد الإدارة...">{{ old('body') }}</textarea>
        @error('body') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
        <div class="flex flex-wrap items-center gap-3 mt-2">
            <button class="bg-amber-400 hover:bg-amber-300 text-slate-900 font-black text-sm px-6 py-2.5 rounded-xl"><i class="fa-solid fa-paper-plane"></i> إرسال الرد</button>
            <label class="text-xs text-slate-300 flex items-center gap-2"><input type="checkbox" name="close" value="1"> إغلاق التذكرة بعد الرد</label>
        </div>
    </form>
</div>
@endsection
