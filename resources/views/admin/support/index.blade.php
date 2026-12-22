@extends('layouts.admin')

@section('title', 'تذاكر الدعم | إدارة صفقه Safqah')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <h1 class="text-xl font-black text-white"><i class="fa-solid fa-ticket text-amber-400"></i> تذاكر الدعم</h1>
    <div class="flex flex-wrap gap-2 text-xs font-bold">
        <a href="{{ route('admin.support.index') }}" class="px-3 py-1.5 rounded-lg {{ $status ? 'bg-slate-800 text-slate-300' : 'bg-brand-500 text-white' }}">الكل ({{ $counts->sum() }})</a>
        @foreach(\App\Models\SupportTicket::STATUSES as $key => $meta)
            <a href="{{ route('admin.support.index', ['status' => $key]) }}" class="px-3 py-1.5 rounded-lg {{ $status === $key ? 'bg-brand-500 text-white' : 'bg-slate-800 text-slate-300' }}">{{ $meta['label'] }} ({{ $counts[$key] ?? 0 }})</a>
        @endforeach
    </div>
</div>

<div class="space-y-3">
    @forelse($tickets as $ticket)
        <a href="{{ route('admin.support.show', $ticket->id) }}" class="block bg-slate-900 border border-slate-800 hover:border-amber-400 rounded-2xl p-4 transition">
            <div class="flex items-center justify-between gap-3">
                <p class="font-black text-sm text-white truncate">{{ $ticket->subject }}</p>
                <span class="flex-shrink-0 text-[11px] font-bold border rounded-full px-2.5 py-0.5 {{ \App\Models\SupportTicket::STATUSES[$ticket->status]['class'] }}">{{ \App\Models\SupportTicket::STATUSES[$ticket->status]['label'] }}</span>
            </div>
            <p class="text-xs text-slate-400 mt-1.5">
                <span dir="ltr">{{ $ticket->number }}</span> • {{ $ticket->user?->name }} • {{ \App\Models\SupportTicket::CATEGORIES[$ticket->category] ?? 'أمر آخر' }} • {{ $ticket->last_reply_at?->locale('ar')->diffForHumans() }}
            </p>
        </a>
    @empty
        <div class="border border-dashed border-slate-700 rounded-2xl p-10 text-center text-slate-400 text-sm">لا توجد تذاكر.</div>
    @endforelse
</div>
<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
