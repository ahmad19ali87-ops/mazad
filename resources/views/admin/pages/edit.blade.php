@extends('layouts.admin')

@section('title', 'تعديل: ' . $page['title_ar'])

@section('content')
@php
    $field = 'w-full bg-slate-950 text-white border border-slate-700 rounded-xl px-3 py-2.5 text-sm';
    $sections = old('sections', $page['sections']);
@endphp
<div class="max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-3 mb-4">
        <a href="{{ route('admin.pages.index') }}" class="text-xs font-bold text-amber-400 hover:underline"><i class="fa-solid fa-arrow-right"></i> كل الصفحات</a>
        <a href="{{ route('info.' . $key) }}?lang=ar" target="_blank" rel="noopener" class="text-xs font-bold text-slate-300 hover:underline">عرض الصفحة</a>
    </div>

    @if($errors->any())
        <div class="bg-rose-950 border border-rose-800 text-rose-200 text-xs rounded-xl p-3 mb-4">{{ $errors->first() }}</div>
    @endif

    <p class="text-xs text-slate-400 mb-4">كل سطر في النص يظهر نقطة مستقلة. إن تركت الخانة الإنجليزية فارغة ظهر النص العربي.</p>

    <form method="POST" action="{{ route('admin.pages.update', $key) }}" id="page-form" class="space-y-4">
        @csrf
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 grid grid-cols-1 md:grid-cols-2 gap-3">
            <input name="title_ar" value="{{ old('title_ar', $page['title_ar']) }}" required maxlength="150" dir="rtl" aria-label="عنوان الصفحة بالعربية" class="{{ $field }}">
            <input name="title_en" value="{{ old('title_en', $page['title_en']) }}" maxlength="150" dir="ltr" aria-label="عنوان الصفحة بالإنجليزية" class="{{ $field }}">
            <textarea name="intro_ar" rows="3" maxlength="600" dir="rtl" aria-label="المقدمة بالعربية" class="{{ $field }}">{{ old('intro_ar', $page['intro_ar']) }}</textarea>
            <textarea name="intro_en" rows="3" maxlength="600" dir="ltr" aria-label="المقدمة بالإنجليزية" class="{{ $field }}">{{ old('intro_en', $page['intro_en']) }}</textarea>
        </div>

        <div id="sections" class="space-y-4">
            @foreach($sections as $i => $section)
                @include('admin.pages.section', ['i' => $i, 'section' => $section])
            @endforeach
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <button type="button" id="add-section" class="bg-slate-700 hover:bg-slate-600 text-white font-bold text-xs px-4 py-2.5 rounded-xl">+ إضافة قسم</button>
            <button class="bg-amber-400 hover:bg-amber-300 text-slate-900 font-black text-sm px-8 py-2.5 rounded-xl">حفظ الصفحة</button>
        </div>
    </form>

    <template id="section-template">
        @include('admin.pages.section', ['i' => '__INDEX__', 'section' => []])
    </template>

    @if(\App\Support\InfoPages::isCustomized($key))
        <form method="POST" action="{{ route('admin.pages.reset', $key) }}" class="mt-6" onsubmit="return confirm('سيُحذف تعديلك ويعود النص الأصلي. متأكد؟');">
            @csrf
            <button class="text-xs font-bold text-rose-400 hover:underline">استعادة النص الأصلي</button>
        </form>
    @endif
</div>

<script>
    (function () {
        const form = document.getElementById('page-form');
        const list = document.getElementById('sections');
        const template = document.getElementById('section-template');
        let next = Date.now();

        document.getElementById('add-section').addEventListener('click', function () {
            list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', next++));
        });

        list.addEventListener('click', function (event) {
            const button = event.target.closest('[data-action]');
            if (!button) return;
            const section = button.closest('[data-section]');
            if (button.dataset.action === 'remove' && confirm('حذف هذا القسم؟')) section.remove();
            if (button.dataset.action === 'up' && section.previousElementSibling) list.insertBefore(section, section.previousElementSibling);
            if (button.dataset.action === 'down' && section.nextElementSibling) list.insertBefore(section.nextElementSibling, section);
        });
    })();
</script>
@endsection
