@extends('layouts.admin')

@section('title', 'الصفحات التعريفية')

@section('content')
<div class="max-w-3xl mx-auto">
    <h1 class="text-xl font-black text-white mb-1">الصفحات التعريفية</h1>
    <p class="text-xs text-slate-400 mb-5">سياسة الخصوصية وشروط الاستخدام تُعدَّل من «المظهر والواجهة».</p>

    <div class="space-y-3">
        @foreach($keys as $key)
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-black text-white text-sm">{{ \App\Support\InfoPages::editable($key)['title_ar'] }}</p>
                    <p class="text-[11px] text-slate-400 mt-1">{{ \App\Support\InfoPages::isCustomized($key) ? 'معدّلة' : 'النص الأصلي' }}</p>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <a href="{{ route('info.' . $key) }}?lang=ar" target="_blank" rel="noopener" class="text-xs font-bold text-slate-300 hover:underline">عرض</a>
                    <a href="{{ route('admin.pages.edit', $key) }}" class="bg-amber-400 hover:bg-amber-300 text-slate-900 font-black text-xs px-4 py-2 rounded-lg">تعديل</a>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
