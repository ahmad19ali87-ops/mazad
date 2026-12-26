@extends('layouts.app')

@section('title', __('تذاكر الدعم | صفقه Safqah'))

@section('content')
<div class="max-w-5xl mx-auto px-4 py-8 grid grid-cols-1 lg:grid-cols-5 gap-6">
    <div class="lg:col-span-2">
        <form method="POST" action="{{ route('support.store') }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            @csrf
            <h2 class="font-black text-slate-900 flex items-center gap-2"><i class="fa-solid fa-pen-to-square text-brand-500"></i> {{ __('تذكرة جديدة') }}</h2>
            <div>
                <label for="category" class="block text-xs font-bold text-slate-700 mb-1">{{ __('نوع الطلب') }}</label>
                <select id="category" name="category" class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm bg-white">
                    @foreach(\App\Models\SupportTicket::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', request('category')) === $key)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-500 mt-1">{{ __('التوثيق للبائع الحقيقي: محل أو معرض أو فرد نشط في البيع. اذكر اسم نشاطك وعنوانه ورقم التواصل، ولا ترسل صور هويات.') }}</p>
            </div>
            <div>
                <label for="subject" class="block text-xs font-bold text-slate-700 mb-1">{{ __('العنوان') }}</label>
                <input id="subject" name="subject" value="{{ old('subject') }}" required maxlength="150" class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm" placeholder="{{ __('باختصار، ما الموضوع؟') }}">
                @error('subject') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="body" class="block text-xs font-bold text-slate-700 mb-1">{{ __('التفاصيل') }}</label>
                <textarea id="body" name="body" rows="5" required maxlength="3000" class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm" placeholder="{{ __('اشرح طلبك أو المشكلة...') }}">{{ old('body') }}</textarea>
                @error('body') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <button class="w-full bg-brand-500 hover:bg-brand-600 text-white font-black text-sm py-3 rounded-xl transition">
                <i class="fa-solid fa-paper-plane"></i> {{ __('إرسال التذكرة') }}
            </button>
        </form>
    </div>

    <div class="lg:col-span-3">
        <h1 class="text-xl font-black text-slate-900 mb-3">{{ __('تذاكري') }}</h1>
        <div class="space-y-3">
            @forelse($tickets as $ticket)
                <a href="{{ route('support.show', $ticket->id) }}" class="block bg-white rounded-2xl border border-slate-200 p-4 hover:border-brand-500 hover:shadow-md transition">
                    <div class="flex items-center justify-between gap-3">
                        <p class="font-black text-sm text-slate-900 truncate">{{ $ticket->subject }}</p>
                        <span class="flex-shrink-0 text-[11px] font-bold border rounded-full px-2.5 py-0.5 {{ \App\Models\SupportTicket::STATUSES[$ticket->status]['class'] }}">{{ __(\App\Models\SupportTicket::STATUSES[$ticket->status]['label']) }}</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1.5">
                        <span dir="ltr">{{ $ticket->number }}</span> • {{ __(\App\Models\SupportTicket::CATEGORIES[$ticket->category] ?? 'أمر آخر') }} • {{ $ticket->last_reply_at?->diffForHumans() }}
                    </p>
                </a>
            @empty
                <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center text-slate-500 text-sm">
                    <i class="fa-solid fa-ticket text-3xl text-slate-300 mb-3 block"></i>
                    {{ __('لا توجد تذاكر بعد.') }}
                </div>
            @endforelse
        </div>
        <div class="mt-4">{{ $tickets->links() }}</div>
    </div>
</div>
@endsection
