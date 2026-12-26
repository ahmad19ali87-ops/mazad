@extends('layouts.app')

@section('title', __($page['title']) . ' | ' . __('صفقه Safqah'))

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <div class="rounded-3xl bg-gradient-to-l from-brand-800 to-brand-500 text-white p-7 sm:p-9 shadow-xl">
        <span class="inline-flex w-12 h-12 rounded-2xl bg-white/10 border border-white/20 items-center justify-center text-xl text-amber-300"><i class="fa-solid {{ $page['icon'] }}"></i></span>
        <h1 class="text-2xl sm:text-3xl font-black mt-4">{{ __($page['title']) }}</h1>
        <p class="text-sm text-white/80 mt-2 leading-relaxed">{{ __($page['intro']) }}</p>
    </div>

    <div class="mt-6 space-y-3">
        @foreach($page['sections'] as [$heading, $items])
            @if($key === 'faq')
                <details class="bg-white rounded-2xl border border-slate-200 p-5">
                    <summary class="font-black text-slate-900 text-sm cursor-pointer">{{ __($heading) }}</summary>
                    @foreach($items as $item)
                        <p class="text-sm text-slate-600 leading-relaxed mt-3">{{ __($item) }}</p>
                    @endforeach
                </details>
            @else
                <section class="bg-white rounded-2xl border border-slate-200 p-5">
                    <h2 class="font-black text-slate-900 text-sm">{{ __($heading) }}</h2>
                    <ul class="list-disc list-inside mt-3 space-y-2 text-sm text-slate-600 leading-relaxed">
                        @foreach($items as $item)
                            <li>{{ __($item) }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endforeach
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
        @if($key === 'delete-account')
            @php $supportEmail = \App\Models\SiteSetting::get('support_email') ?: 'info@ahmadinsights.online'; @endphp
            <a href="{{ route('dashboard') }}" class="bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-5 py-3 rounded-xl transition">{{ __('لوحة حسابي') }}</a>
            <a href="mailto:{{ $supportEmail }}?subject={{ rawurlencode(__('طلب حذف حساب')) }}" class="bg-white border border-slate-200 text-slate-800 text-xs font-bold px-5 py-3 rounded-xl">{{ __('راسلنا بالبريد') }}</a>
        @else
            <p class="w-full text-center text-xs text-slate-500">{{ __('ما زال لديك سؤال؟ نحن هنا للمساعدة.') }}</p>
            <a href="{{ route('contact') }}" class="bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-5 py-3 rounded-xl transition">{{ __('اتصل بنا') }}</a>
        @endif
    </div>
</div>
@endsection
