@extends('layouts.admin')

@section('title', 'تعديل قسم ' . $category->name_ar)

@section('content')
@php($input = 'w-full bg-slate-900 border border-slate-700 rounded-xl p-2.5 text-white')

<div class="max-w-3xl space-y-5">
    <div class="flex justify-between items-center gap-3">
        <h1 class="text-xl font-black text-white">تعديل قسم: {{ $category->name_ar }}</h1>
        <a href="{{ route('admin.categories.index') }}" class="text-xs text-slate-300 hover:text-white">← كل الأقسام</a>
    </div>

    @if($errors->any())
        <div class="bg-red-900/40 border border-red-700 text-red-200 text-xs rounded-xl p-3">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('admin.categories.update', $category->id) }}" method="POST" class="bg-slate-800/80 rounded-2xl border border-slate-700/80 p-5 space-y-4 text-xs">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="text-slate-400">الاسم بالعربية<input type="text" name="name_ar" value="{{ old('name_ar', $category->name_ar) }}" class="{{ $input }}" required></label>
            <label class="text-slate-400">الاسم بالإنجليزية<input type="text" name="name_en" value="{{ old('name_en', $category->name_en) }}" class="{{ $input }}" dir="ltr"></label>
            <label class="text-slate-400">الترتيب (0 هو الأول، وآخر رقم {{ $total - 1 }})<input type="number" name="sort_order" min="0" max="{{ $total - 1 }}" value="{{ old('sort_order', $category->sort_order) }}" class="{{ $input }}"></label>
            <label class="text-slate-400">اسم الأيقونة (اختياري)<input type="text" name="icon" value="{{ old('icon', $category->icon) }}" class="{{ $input }}" dir="ltr"></label>
        </div>
        <label class="block text-slate-400">وصف القسم<textarea name="description" rows="2" class="{{ $input }}">{{ old('description', $category->description) }}</textarea></label>
        <label class="block text-slate-400">مثال عنوان الإعلان (يظهر داخل خانة العنوان)<input type="text" name="title_hint" value="{{ old('title_hint', $category->title_hint) }}" class="{{ $input }}" placeholder="مثال: زيت زيتون بلدي 16 ليتر"></label>
        <label class="block text-slate-400">مثال الوصف (يظهر داخل خانة الوصف)<input type="text" name="desc_hint" value="{{ old('desc_hint', $category->desc_hint) }}" class="{{ $input }}"></label>
        <label class="flex items-center gap-2 text-slate-200"><input type="checkbox" name="has_condition" value="1" @checked(old('has_condition', $category->has_condition))><span>إظهار «جديد / مستعمل» (لإعلانات البيع والشراء). ألغها للأقسام التي لا تناسبها، وأضف حقل اختيار بدلها إن شئت.</span></label>
        <label class="flex items-center gap-2 text-slate-200"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))><span>القسم ظاهر للمستخدمين</span></label>

        <div class="border-t border-slate-700 pt-4">
            <h2 class="text-sm font-bold text-white mb-1">حقول القسم</h2>
            <p class="text-slate-400 mb-3">تظهر عند إضافة إعلان في هذا القسم وفروعه التي ترث منه. الإلزامي يُفرض على إعلانات البيع والإيجار فقط.</p>
            @include('admin.categories._fields', ['fields' => $category->fields ?? []])
        </div>

        <button type="submit" class="w-full bg-brand-500 hover:bg-brand-600 text-white font-bold py-2.5 rounded-xl">حفظ القسم</button>
    </form>

    <div class="bg-slate-800/80 rounded-2xl border border-slate-700/80 p-5 text-xs">
        <h2 class="text-sm font-bold text-white mb-3">الأقسام الفرعية</h2>
        <div class="space-y-2 mb-4">
            @forelse($category->subcategories as $sub)
                <div class="flex items-center justify-between bg-slate-900/70 border border-slate-700 rounded-xl px-3 py-2">
                    <span class="text-slate-200">{{ $sub->sort_order }}. {{ $sub->name_ar }}
                        <span class="text-slate-500">— {{ $sub->fields === null ? 'يرث حقول القسم' : count($sub->fields) . ' حقول خاصة' }}{{ $sub->is_active ? '' : ' • مخفي' }}</span>
                    </span>
                    <a href="{{ route('admin.subcategories.edit', $sub->id) }}" class="bg-blue-600 hover:bg-blue-500 text-white font-bold px-3 py-1 rounded-lg">تعديل</a>
                </div>
            @empty
                <p class="text-slate-500">لا توجد فروع مضافة بعد</p>
            @endforelse
        </div>
        <form action="{{ route('admin.subcategories.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            @csrf
            <input type="hidden" name="category_id" value="{{ $category->id }}">
            <input type="text" name="name_ar" placeholder="اسم القسم الفرعي الجديد" class="{{ $input }}" required>
            <input type="text" name="name_en" placeholder="الاسم بالإنجليزية (اختياري)" class="{{ $input }}" dir="ltr">
            <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl py-2.5">إضافة قسم فرعي</button>
        </form>
    </div>
</div>
@endsection
