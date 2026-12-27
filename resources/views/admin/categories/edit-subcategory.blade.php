@extends('layouts.admin')

@section('title', 'تعديل القسم الفرعي ' . $sub->name_ar)

@section('content')
@php($input = 'w-full bg-slate-900 border border-slate-700 rounded-xl p-2.5 text-white')
@php($conditionMode = old('condition_mode', $sub->has_condition === null ? 'inherit' : ($sub->has_condition ? 'yes' : 'no')))
@php($fieldsMode = old('fields_mode', $sub->fields === null ? 'inherit' : 'custom'))

<div class="max-w-3xl space-y-5">
    <div class="flex justify-between items-center gap-3">
        <h1 class="text-xl font-black text-white">{{ $sub->category->name_ar }} ← {{ $sub->name_ar }}</h1>
        <a href="{{ route('admin.categories.edit', $sub->category_id) }}" class="text-xs text-slate-300 hover:text-white">← رجوع للقسم</a>
    </div>

    @if($errors->any())
        <div class="bg-red-900/40 border border-red-700 text-red-200 text-xs rounded-xl p-3">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('admin.subcategories.update', $sub->id) }}" method="POST" class="bg-slate-800/80 rounded-2xl border border-slate-700/80 p-5 space-y-4 text-xs">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="text-slate-400">الاسم بالعربية<input type="text" name="name_ar" value="{{ old('name_ar', $sub->name_ar) }}" class="{{ $input }}" required></label>
            <label class="text-slate-400">الاسم بالإنجليزية<input type="text" name="name_en" value="{{ old('name_en', $sub->name_en) }}" class="{{ $input }}" dir="ltr"></label>
            <label class="text-slate-400">الترتيب (0 هو الأول، وآخر رقم {{ $total - 1 }})<input type="number" name="sort_order" min="0" max="{{ $total - 1 }}" value="{{ old('sort_order', $sub->sort_order) }}" class="{{ $input }}"></label>
            <label class="text-slate-400">«جديد / مستعمل»
                <select name="condition_mode" class="{{ $input }}">
                    <option value="inherit" @selected($conditionMode === 'inherit')>مثل القسم الرئيسي</option>
                    <option value="yes" @selected($conditionMode === 'yes')>إظهار</option>
                    <option value="no" @selected($conditionMode === 'no')>إخفاء</option>
                </select>
            </label>
        </div>
        <label class="block text-slate-400">مثال عنوان الإعلان<input type="text" name="title_hint" value="{{ old('title_hint', $sub->title_hint) }}" class="{{ $input }}" placeholder="فارغ = مثال القسم الرئيسي"></label>
        <label class="block text-slate-400">مثال الوصف<input type="text" name="desc_hint" value="{{ old('desc_hint', $sub->desc_hint) }}" class="{{ $input }}" placeholder="فارغ = مثال القسم الرئيسي"></label>
        <label class="flex items-center gap-2 text-slate-200"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $sub->is_active))><span>ظاهر للمستخدمين</span></label>

        <div class="border-t border-slate-700 pt-4 space-y-3">
            <h2 class="text-sm font-bold text-white">الحقول</h2>
            <label class="flex items-center gap-2 text-slate-200"><input type="radio" name="fields_mode" value="inherit" @checked($fieldsMode === 'inherit')><span>يرث حقول القسم الرئيسي</span></label>
            <label class="flex items-center gap-2 text-slate-200"><input type="radio" name="fields_mode" value="custom" @checked($fieldsMode === 'custom')><span>حقول خاصة بهذا الفرع (اتركها فارغة إن لم يحتج أي حقل)</span></label>
            <div id="customFields">
                @include('admin.categories._fields', ['fields' => $sub->fields ?? $sub->category->fields ?? []])
            </div>
        </div>

        <button type="submit" class="w-full bg-brand-500 hover:bg-brand-600 text-white font-bold py-2.5 rounded-xl">حفظ القسم الفرعي</button>
    </form>
</div>

@push('scripts')
<script>
(() => {
    const box = document.getElementById('customFields');
    const sync = () => box.style.display = document.querySelector('[name="fields_mode"]:checked').value === 'custom' ? '' : 'none';
    document.querySelectorAll('[name="fields_mode"]').forEach(r => r.addEventListener('change', sync));
    sync();
})();
</script>
@endpush
@endsection
