@extends('layouts.app')

@section('title', __('تذكرة') . ' ' . $ticket->number . ' | ' . __('صفقه Safqah'))

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <a href="{{ route('support.index') }}" class="text-xs font-bold text-brand-500 hover:underline"><i class="fa-solid fa-arrow-right"></i> {{ __('كل تذاكري') }}</a>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 mt-3 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="font-black text-slate-900 break-words">{{ $ticket->subject }}</h1>
            <p class="text-xs text-slate-500 mt-1"><span dir="ltr">{{ $ticket->number }}</span> • {{ __(\App\Models\SupportTicket::CATEGORIES[$ticket->category] ?? 'أمر آخر') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-[11px] font-bold border rounded-full px-2.5 py-1 {{ \App\Models\SupportTicket::STATUSES[$ticket->status]['class'] }}">{{ __(\App\Models\SupportTicket::STATUSES[$ticket->status]['label']) }}</span>
            @unless($ticket->isClosed())
                <form method="POST" action="{{ route('support.close', $ticket->id) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('إغلاق التذكرة؟')) }})">
                    @csrf
                    <button class="text-xs font-bold border border-slate-300 text-slate-600 hover:bg-slate-100 rounded-lg px-3 py-1.5">{{ __('إغلاق التذكرة') }}</button>
                </form>
            @endunless
        </div>
    </div>

    @include('support.messages')

    @if($ticket->isClosed())
        <div class="mt-6 bg-slate-100 border border-slate-200 rounded-2xl p-4 text-center text-sm text-slate-600">
            <i class="fa-solid fa-lock"></i> {{ __('هذه التذكرة مغلقة.') }} <a href="{{ route('support.index') }}" class="font-bold text-brand-500 hover:underline">{{ __('افتح تذكرة جديدة') }}</a>
        </div>
    @else
        <form method="POST" action="{{ route('support.reply', $ticket->id) }}" class="mt-6 bg-white rounded-2xl border border-slate-200 p-4">
            @csrf
            <textarea name="body" rows="3" required maxlength="3000" aria-label="{{ __('ردك') }}" class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm" placeholder="{{ __('اكتب ردك...') }}">{{ old('body') }}</textarea>
            @error('body') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            <button class="mt-2 bg-brand-500 hover:bg-brand-600 text-white font-black text-sm px-6 py-2.5 rounded-xl"><i class="fa-solid fa-paper-plane"></i> {{ __('إرسال') }}</button>
        </form>
    @endif
</div>
@endsection
