@extends('layouts.app')

@section('title', __('تنبيهات البحث | صفقه Safqah'))

@section('content')
<div class="max-w-3xl mx-auto px-4 py-10">
    <div class="mb-6 pb-3 border-b border-slate-200">
        <h1 class="text-2xl font-black text-slate-900 flex items-center gap-2">
            <i class="fa-solid fa-magnifying-glass text-brand-500"></i> {{ __('تنبيهات البحث') }}
        </h1>
        <p class="text-xs text-slate-500 mt-1">{{ __('يصلك إشعار عند نشر إعلان جديد يطابق أحد هذه الأبحاث.') }}</p>
    </div>

    @if($searches->isEmpty())
        <p class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-600">
            {{ __('لا توجد تنبيهات بعد. ابحث في الإعلانات ثم اضغط «نبّهني».') }}
            <a href="{{ route('listings.index') }}" class="block mt-3 font-bold text-brand-500 hover:underline">{{ __('سوق الإعلانات') }}</a>
        </p>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100 shadow-sm">
            @foreach($searches as $search)
                <div class="p-4 flex items-center justify-between gap-3">
                    <span class="text-sm font-bold text-slate-800">{{ $search->label }}</span>
                    <form method="POST" action="{{ route('saved-searches.destroy', $search->id) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">{{ __('حذف') }}</button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
