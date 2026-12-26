@extends('errors.layout')

@section('title', __('419 - انتهت صلاحية الصفحة'))

@section('content')
<div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-amber-50 text-amber-600 mb-4 shadow-inner">
    <i class="fa-solid fa-hourglass-end text-4xl"></i>
</div>
<h1 class="text-2xl md:text-3xl font-black text-slate-900 mb-2">{{ __('انتهت صلاحية الصفحة') }}</h1>
<p class="text-xs md:text-sm text-slate-500 max-w-md mx-auto mb-6 leading-relaxed">{{ __('بقيت الصفحة مفتوحة مدة طويلة. ارجع وحدّثها ثم أعد المحاولة.') }}</p>
<div class="flex flex-wrap items-center justify-center gap-3">
    <button onclick="window.history.back()" class="bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold px-4 py-2.5 rounded-xl border border-slate-200 cursor-pointer">{{ __('الرجوع للصفحة السابقة') }}</button>
    <a href="{{ route('home') }}" class="bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl">{{ __('الصفحة الرئيسية') }}</a>
</div>
@endsection
