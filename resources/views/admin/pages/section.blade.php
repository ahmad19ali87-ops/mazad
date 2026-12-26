@php $field = 'w-full bg-slate-950 text-white border border-slate-700 rounded-xl px-3 py-2 text-sm'; @endphp
<div data-section class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
    <div class="flex items-center justify-end gap-2 mb-3 text-xs">
        <button type="button" data-action="up" class="px-3 py-1 rounded-lg bg-slate-700 text-white" aria-label="نقل القسم لأعلى">↑</button>
        <button type="button" data-action="down" class="px-3 py-1 rounded-lg bg-slate-700 text-white" aria-label="نقل القسم لأسفل">↓</button>
        <button type="button" data-action="remove" class="px-3 py-1 rounded-lg bg-rose-700 text-white">حذف القسم</button>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div class="space-y-2">
            <input name="sections[{{ $i }}][heading_ar]" value="{{ $section['heading_ar'] ?? '' }}" required maxlength="200" dir="rtl" placeholder="العنوان (عربي)" aria-label="عنوان القسم بالعربية" class="{{ $field }}">
            <textarea name="sections[{{ $i }}][body_ar]" rows="6" required maxlength="4000" dir="rtl" placeholder="النص (عربي)، كل سطر نقطة" aria-label="نص القسم بالعربية" class="{{ $field }}">{{ $section['body_ar'] ?? '' }}</textarea>
        </div>
        <div class="space-y-2">
            <input name="sections[{{ $i }}][heading_en]" value="{{ $section['heading_en'] ?? '' }}" maxlength="200" dir="ltr" placeholder="Heading (English)" aria-label="عنوان القسم بالإنجليزية" class="{{ $field }}">
            <textarea name="sections[{{ $i }}][body_en]" rows="6" maxlength="4000" dir="ltr" placeholder="Text (English), one point per line" aria-label="نص القسم بالإنجليزية" class="{{ $field }}">{{ $section['body_en'] ?? '' }}</textarea>
        </div>
    </div>
</div>
