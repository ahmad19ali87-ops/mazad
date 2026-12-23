@extends('layouts.app')

@section('title', __('اتصل بنا | صفقه Safqah'))

@section('content')
@php
    $emails = [
        'بريد الدعم' => \App\Models\SiteSetting::get('support_email') ?: 'info@ahmadinsights.online',
        'بريد بديل' => \App\Models\SiteSetting::get('support_email_secondary') ?: 'ahmad19ali87@gmail.com',
    ];
    $devName = \App\Models\SiteSetting::get('developer_name') ?: \App\Models\SiteSetting::defaultDeveloperName();
    $devUrl = \App\Models\SiteSetting::get('developer_url') ?: \App\Models\SiteSetting::defaultDeveloperUrl();
@endphp
<div class="max-w-5xl mx-auto px-4 py-8">
    <div class="rounded-3xl bg-gradient-to-l from-brand-800 to-brand-500 text-white p-8 sm:p-10 shadow-xl">
        <span class="inline-flex items-center gap-2 bg-white/10 border border-white/20 rounded-full px-3 py-1 text-xs font-bold">
            <i class="fa-solid fa-headset text-amber-300"></i> {{ __('مركز المساعدة') }}
        </span>
        <h1 class="text-2xl sm:text-3xl font-black mt-4">{{ __('كيف يمكننا مساعدتك؟') }}</h1>
        <p class="text-sm text-white/80 mt-2 max-w-xl leading-relaxed">{{ __('افتح تذكرة دعم وتابع رد الإدارة عليها من حسابك، أو راسلنا بالبريد الإلكتروني.') }}</p>
        <a href="{{ route('support.index') }}" class="mt-6 inline-flex items-center gap-2 bg-amber-400 hover:bg-amber-300 text-slate-900 font-black text-sm px-6 py-3 rounded-xl shadow transition">
            <i class="fa-solid fa-ticket"></i> {{ __('فتح تذكرة دعم') }}
        </a>
        @guest
            <p class="text-xs text-white/70 mt-2">{{ __('يلزم تسجيل الدخول لفتح تذكرة. إن تعذّر عليك الدخول فراسلنا بالبريد.') }}</p>
        @endguest
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
        @foreach($emails as $label => $email)
            <a href="mailto:{{ $email }}" class="bg-white rounded-2xl border border-slate-200 p-6 text-center hover:border-brand-500 hover:shadow-lg transition">
                <span class="inline-flex w-12 h-12 rounded-full bg-brand-500/10 text-brand-500 items-center justify-center text-lg"><i class="fa-solid fa-envelope"></i></span>
                <p class="font-black text-slate-900 text-sm mt-3">{{ __($label) }}</p>
                <p class="text-xs text-slate-500 mt-1 break-all" dir="ltr">{{ $email }}</p>
            </a>
        @endforeach
        <a href="{{ $devUrl }}" target="_blank" rel="noopener noreferrer" class="bg-white rounded-2xl border border-slate-200 p-6 text-center hover:border-brand-500 hover:shadow-lg transition">
            <span class="inline-flex w-12 h-12 rounded-full bg-amber-400/20 text-amber-600 items-center justify-center text-lg"><i class="fa-solid fa-code"></i></span>
            <p class="font-black text-slate-900 text-sm mt-3">{{ __('المطور:') }} {{ $devName }}</p>
            <p class="text-xs text-slate-500 mt-1" dir="ltr">{{ str_replace(['https://', 'http://'], '', $devUrl) }}</p>
        </a>
    </div>
</div>
@endsection
