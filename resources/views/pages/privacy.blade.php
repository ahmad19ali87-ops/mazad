@extends('layouts.app')

@section('title', __('سياسة الخصوصية وشروط الاستخدام | صفقه Safqah'))
@section('meta_description', __('سياسة الخصوصية وشروط استخدام منصة صفقه Safqah: كيف نحمي بياناتك وقواعد نشر الإعلانات والتعامل بين المستخدمين.'))

@section('content')
<div class="max-w-4xl mx-auto px-4 py-12 space-y-8">
    <!-- Hero -->
    <div class="rounded-3xl mzad-gradient p-8 text-white shadow-lg text-center">
        <div class="w-14 h-14 rounded-2xl bg-white/15 flex items-center justify-center mx-auto mb-4 text-amber-400 text-2xl">
            <i class="fa-solid fa-shield-halved"></i>
        </div>
        <h1 class="text-2xl md:text-3xl font-black mb-2">{{ __('سياسة الخصوصية وحماية البيانات') }}</h1>
        <p class="text-xs md:text-sm text-rose-100 max-w-xl mx-auto">
            {{ __('التزامنا الكامل بأمان بياناتك وشفافية استخدام منصة وتطبيق صفقه Safqah') }}
        </p>
    </div>

    <!-- Privacy Policy Card -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 md:p-8 shadow-sm">
        <h2 class="text-lg font-black text-slate-900 mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
            <i class="fa-solid fa-user-shield text-brand-500"></i>
            <span>{{ __('تفاصيل سياسة الخصوصية') }}</span>
        </h2>
        <div class="text-xs md:text-sm text-slate-700 leading-8 whitespace-pre-line">{{ __(str_replace("\r\n", "\n", $privacyText)) }}</div>
    </div>

    <!-- Terms Card -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 md:p-8 shadow-sm">
        <h2 class="text-lg font-black text-slate-900 mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
            <i class="fa-solid fa-scale-balanced text-amber-600"></i>
            <span>{{ __('تعليمات وشروط الاستخدام وإخلاء المسؤولية') }}</span>
        </h2>
        <div class="text-xs md:text-sm text-slate-700 leading-8 whitespace-pre-line">{{ __(str_replace("\r\n", "\n", $termsText)) }}</div>
    </div>

    <!-- Developer Credit Card -->
    <div class="bg-slate-900 text-white rounded-3xl p-6 md:p-8 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-lg">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-400/15 border border-amber-400/30 flex items-center justify-center text-amber-400 text-xl">
                <i class="fa-solid fa-code"></i>
            </div>
            <div>
                <span class="text-[11px] text-slate-400 block">{{ __('تطوير وهندسة البرمجيات') }}</span>
                <h3 class="text-base font-black text-white">{{ __('المطور:') }} {{ $developerName }}</h3>
                <a href="{{ $developerUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs text-amber-400 hover:underline font-mono">
                    {{ str_replace(['https://', 'http://'], '', $developerUrl) }}
                </a>
            </div>
        </div>
        <a href="{{ $developerUrl }}" target="_blank" rel="noopener noreferrer" class="bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition flex items-center gap-2">
            <span>{{ __('زيارة موقع المطور') }}</span>
            <i class="fa-solid fa-arrow-up-right-from-square"></i>
        </a>
    </div>
</div>
@endsection
