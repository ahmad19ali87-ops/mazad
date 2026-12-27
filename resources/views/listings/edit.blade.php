@extends('layouts.app')

@section('title', __('تعديل السلعة:') . ' ' . $listing->title . ' | ' . __('صفقه Safqah'))

@section('content')

<div class="max-w-4xl mx-auto px-4 py-10">
    <div class="mb-6 pb-3 border-b border-slate-200">
        <h1 class="text-2xl font-black text-slate-900">{{ __('تعديل الإعلان:') }} {{ $listing->title }}</h1>
        <p class="text-xs text-slate-500 mt-1">{{ __('تحديث بيانات السلعة أو تغيير حالتها وسعرها') }}</p>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 p-6 md:p-8 shadow-sm">
        @if ($errors->any())
            <div class="bg-red-50 border-r-4 border-red-500 p-4 rounded-xl mb-6">
                <ul class="text-xs text-red-700 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('listings.update', $listing->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="fields_version" value="2">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Title -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('اسم القطعة أو الإعلان') }}</label>
                    <input type="text" name="title" value="{{ old('title', $listing->title) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none" required>
                </div>

                <!-- Listing Type -->
                <div class="md:col-span-2 bg-slate-50 border border-slate-200/80 rounded-2xl p-4">
                    <label class="block text-xs font-black text-slate-900 mb-2">{{ __('نوع الإعلان والغرض') }} <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2.5">
                        @foreach(array_merge([
                            ['sale', 'بيع', 'سلعة للبيع'],
                            ['wanted', 'شراء', 'طلب شراء'],
                            ['rent', 'أعرض للإيجار', 'أنا المؤجِّر'],
                            ['rent_wanted', 'أبحث عن إيجار', 'أنا المستأجر'],
                            ['job_seek', 'بحث عن وظيفة', 'سيرة ذاتية'],
                            ['job_offer', 'عرض عمل', 'شاغر وظيفي'],
                        ], $categories->contains('slug', \App\Models\Listing::LOST_FOUND_CATEGORY) ? [
                            ['lost', 'فقدت شيئاً', 'أبحث عن غرض ضائع'],
                            ['found', 'وجدت شيئاً', 'أبحث عن صاحبه'],
                        ] : []) as [$val, $lbl, $sub])
                            <label class="flex items-center p-2.5 rounded-xl border border-slate-200 bg-white cursor-pointer hover:border-brand-500 transition">
                                <input type="radio" name="listing_type" value="{{ $val }}" {{ old('listing_type', $listing->listing_type) === $val ? 'checked' : '' }} class="text-brand-600 focus:ring-brand-500">
                                <div class="mr-2">
                                    <span class="block text-xs font-bold text-slate-900">{{ __($lbl) }}</span>
                                    <span class="block text-[10px] text-slate-500">{{ __($sub) }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('القسم الرئيسي') }}</label>
                    <select name="category_id" id="editCategory" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs cursor-pointer" required>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" data-slug="{{ $category->slug }}" {{ old('category_id', $listing->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->local_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="editSubcategoryBox">
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('القسم الفرعي') }}</label>
                    <select name="subcategory_id" id="editSubcategory" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs cursor-pointer"></select>
                </div>

                <!-- Status -->
                @if($listing->isUnderModeration())
                    <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-xs text-amber-800">
                        {{ __('هذا الإعلان تحت مراجعة الإدارة أو مرفوض. يمكنك تعديل بياناته، وتغيير حالته للإدارة فقط.') }}
                    </div>
                    @else
                    <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('حالة الإعلان') }}</label>
                    <select name="status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs cursor-pointer">
                        <option value="active" {{ old('status', $listing->status) === 'active' ? 'selected' : '' }}>{{ __('معروض ونشط (Active)') }}</option>
                        <option value="sold" {{ old('status', $listing->status) === 'sold' ? 'selected' : '' }}>{{ __($listing->done_label) }} (Sold)</option>
                        <option value="pending" {{ old('status', $listing->status) === 'pending' ? 'selected' : '' }}>{{ __('موقف مؤقتاً (Pending)') }}</option>
                    </select>
                </div>
                    @endif

                <!-- Condition -->
                <div class="md:col-span-2" id="conditionBox" @if(!$listing->hasCondition()) style="display:none" @endif>
                    <label class="block text-xs font-bold text-slate-700 mb-2">{{ __('حالة القطعة (الجديد أو المستعمل)') }}</label>
                    <div class="grid grid-cols-2 gap-4">
                        <label class="flex items-center p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                            <input type="radio" name="condition" value="new" {{ old('condition', $listing->condition) === 'new' ? 'checked' : '' }} class="text-emerald-600">
                            <span class="mr-2 text-xs font-bold text-slate-900">{{ __('جديد (زيرو / غير مستخدم)') }}</span>
                        </label>
                        <label class="flex items-center p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                            <input type="radio" name="condition" value="used" {{ old('condition', $listing->condition) === 'used' ? 'checked' : '' }} class="text-blue-600">
                            <span class="mr-2 text-xs font-bold text-slate-900">{{ __('مستعمل') }}</span>
                        </label>
                    </div>
                </div>

                <!-- Price & Currency -->
                <div data-price-box>
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('السعر المطلوب') }}</label>
                    <input type="number" step="any" name="price" value="{{ old('price', $listing->price) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none" required>
                </div>

                <div data-price-box>
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('العملة والتفاوض') }}</label>
                    <div class="flex gap-4 items-center pt-2">
                        <label class="flex items-center gap-1.5 text-xs font-bold cursor-pointer">
                            <input type="radio" name="currency" value="SYP" {{ old('currency', $listing->currency) === 'SYP' ? 'checked' : '' }} class="text-brand-500">
                            <span>{{ __('ل.س') }}</span>
                        </label>
                        <label class="flex items-center gap-1.5 text-xs font-bold cursor-pointer">
                            <input type="radio" name="currency" value="USD" {{ old('currency', $listing->currency) === 'USD' ? 'checked' : '' }} class="text-brand-500">
                            <span>$</span>
                        </label>
                        <label class="flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer mr-auto">
                            <input type="checkbox" name="is_negotiable" value="1" {{ old('is_negotiable', $listing->is_negotiable) ? 'checked' : '' }} class="rounded text-brand-500">
                            <span class="font-bold text-emerald-700">{{ __('قابل للتفاوض') }}</span>
                        </label>
                    </div>
                </div>

                <!-- Governorate -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('المحافظة') }}</label>
                    <select name="governorate_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs cursor-pointer" required>
                        @foreach($governorates as $gov)
                            <option value="{{ $gov->id }}" {{ old('governorate_id', $listing->governorate_id) == $gov->id ? 'selected' : '' }}>
                                {{ $gov->local_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Street address -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('تكملة العنوان ومعالم قريبة') }}</label>
                    <input type="text" name="street_address" value="{{ old('street_address', $listing->street_address) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>

                <!-- Description -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('الوصف التفصيلي') }}</label>
                    <textarea name="description" rows="5" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none" required>{{ old('description', $listing->description) }}</textarea>
                </div>

                <div class="md:col-span-2 bg-amber-50/50 border border-amber-200/80 rounded-2xl p-4" id="editFieldsBox">
                    <h4 class="text-xs font-black text-amber-900 mb-3">{{ __('حقول مخصصة لنوع الإعلان والقسم') }}</h4>
                    <div id="editFieldsGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs"></div>
                </div>

                <div class="md:col-span-2">
                    <div class="flex justify-between items-center mb-2">
                        <label class="block text-xs font-bold text-slate-700">{{ __('مواصفات إضافية أخرى (اختياري)') }}</label>
                        <button type="button" id="editAddSpec" class="text-xs font-bold text-brand-500 hover:underline"><i class="fa-solid fa-plus"></i> {{ __('إضافة صف مواصفة') }}</button>
                    </div>
                    <div id="editSpecs" class="space-y-2"></div>
                </div>

                <!-- Existing Images -->
                @if($listing->images->count() > 0)
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('الصور الحالية للسلعة') }}</label>
                        <p class="text-[11px] text-slate-500 mb-2">{{ __('اضغط على X لحذف الصورة، واضغط مرة أخرى للتراجع. يتم الحذف عند حفظ التعديلات.') }}</p>
                        <div class="flex flex-wrap gap-3">
                            @foreach($listing->images as $img)
                                <label class="block w-20 h-20 rounded-xl overflow-hidden border border-slate-200 relative bg-slate-100 shadow-sm cursor-pointer" title="{{ __('إزالة هذه الصورة') }}">
                                    <input type="checkbox" name="delete_image_ids[]" value="{{ $img->id }}" class="peer sr-only" aria-label="{{ __('إزالة هذه الصورة') }} {{ $loop->iteration }}" @checked(in_array($img->id, (array) old('delete_image_ids', [])))>
                                    <img src="{{ $img->url }}" alt="{{ __('صورة السلعة') }} {{ $loop->iteration }}" class="w-full h-full object-cover peer-checked:opacity-30">
                                    <span class="absolute top-1 left-1 w-5 h-5 rounded-full bg-rose-600 peer-checked:bg-slate-700 text-white flex items-center justify-center text-[10px] shadow"><i class="fa-solid fa-xmark"></i></span>
                                    <span class="hidden peer-checked:block absolute bottom-0 inset-x-0 bg-rose-600 text-white text-[9px] text-center font-bold py-0.5">{{ __('ستُحذف') }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Additional Images -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('إضافة صور جديدة (يمكنك حذف أي صورة قبل الحفظ بالضغط على زر X)') }}</label>
                    <div class="border-2 border-dashed border-slate-300 hover:border-brand-500 rounded-2xl p-4 text-center transition bg-slate-50/50">
                        <input type="file" name="images[]" id="editImagesInput" multiple accept="image/jpeg,image/png,image/webp" class="hidden">
                        <label for="editImagesInput" class="cursor-pointer block">
                            <i class="fa-solid fa-cloud-arrow-up text-2xl text-brand-500 mb-1"></i>
                            <p class="text-xs font-bold text-slate-800">{{ __('اضغط لاختيار صور إضافية') }}</p>
                        </label>
                        <div id="editImagesPreview" class="flex flex-wrap gap-2 mt-3 justify-center"></div>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                <a href="{{ route('listings.show', $listing->slug) }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">
                    {{ __('إلغاء') }}
                </a>
                <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs px-6 py-2.5 rounded-xl shadow transition">
                    {{ __('حفظ التعديلات') }}
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const editImagesInput = document.getElementById('editImagesInput');
    const editImagesPreview = document.getElementById('editImagesPreview');
    let editSelectedFiles = [];

    editImagesInput.addEventListener('change', function() {
        if (this.files) {
            Array.from(this.files).forEach(file => {
                if (editSelectedFiles.length < 10) {
                    editSelectedFiles.push(file);
                }
            });
            updateEditPreview();
        }
    });

    function updateEditPreview() {
        const dt = new DataTransfer();
        editSelectedFiles.forEach(file => dt.items.add(file));
        editImagesInput.files = dt.files;

        editImagesPreview.innerHTML = '';
        editSelectedFiles.forEach((file, index) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const div = document.createElement('div');
                div.className = 'w-20 h-20 rounded-xl overflow-hidden border border-slate-200 relative bg-slate-100 shadow-sm';
                div.innerHTML = `
                    <img src="${e.target.result}" alt="{{ __('معاينة الصورة المرفوعة') }}" class="w-full h-full object-cover">
                    <button type="button" onclick="removeEditImage(${index})" 
                            class="absolute top-1 left-1 w-5 h-5 rounded-full bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center text-[10px] shadow transition" 
                            title="{{ __('إزالة هذه الصورة') }}">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                `;
                editImagesPreview.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
    }

    window.removeEditImage = function(index) {
        editSelectedFiles.splice(index, 1);
        updateEditPreview();
    };
</script>
@endpush

@push('scripts')
@include('listings._category_fields')
@php
    $oldSpecs = old('fields_version')
        ? (\App\Support\CategoryFields::collect(request()->duplicate([], old())) ?? [])
        : ($listing->specs ?? []);
@endphp
<script>
    (function () {
        const conditionTypes = @json(\App\Models\Listing::CONDITION_TYPES);
        const lostFoundTypes = @json(\App\Models\Listing::LOST_FOUND_TYPES);
        const lostFoundSlug = @json(\App\Models\Listing::LOST_FOUND_CATEGORY);
        const category = document.getElementById('editCategory');
        const subcategory = document.getElementById('editSubcategory');
        const grid = document.getElementById('editFieldsGrid');
        const specs = Object.assign({}, @json((object) $oldSpecs));
        const subPlaceholder = @json(__('-- اختر القسم الفرعي --'));
        const keyLabel = @json(__('اسم الخاصية'));
        const valueLabel = @json(__('القيمة'));

        const type = () => document.querySelector('input[name="listing_type"]:checked')?.value || 'sale';

        function fields() {
            const info = SafqahFields.resolve(category.value, subcategory.value);
            const enforce = @json(\App\Support\CategoryFields::REQUIRED_FOR).includes(type());
            document.getElementById('editSubcategoryBox').style.display = info.subcategories.length ? '' : 'none';
            SafqahFields.render(grid, info.fields, specs, enforce);
            document.getElementById('editFieldsBox').style.display = info.fields.length ? '' : 'none';
            document.getElementById('conditionBox').style.display =
                conditionTypes.includes(type()) && info.hasCondition ? '' : 'none';
        }

        function toggle() {
            const lostFound = lostFoundTypes.includes(type());
            document.querySelectorAll('[data-price-box]').forEach(box => box.style.display = lostFound ? 'none' : '');
            document.querySelector('input[name="price"]').required = !lostFound;
            const before = category.value;
            Array.from(category.options).forEach(opt => {
                const allowed = (opt.dataset.slug === lostFoundSlug) === lostFound;
                opt.hidden = opt.disabled = !allowed;
                if (lostFound && allowed) category.value = opt.value;
                else if (!allowed && opt.selected) category.selectedIndex = [...category.options].findIndex(o => o.dataset.slug !== lostFoundSlug);
            });
            if (category.value !== before) SafqahFields.fillSubcategories(subcategory, category.value, subPlaceholder);
            fields();
        }

        SafqahFields.fillSubcategories(subcategory, category.value, subPlaceholder, @json(old('subcategory_id', $listing->subcategory_id)));

        // ما ليس من حقول القسم الحالي يظهر صفوفاً قابلة للتعديل والحذف
        const own = SafqahFields.resolve(category.value, subcategory.value).fields.map(f => f.key);
        const rows = document.getElementById('editSpecs');
        Object.entries(specs).filter(([key]) => !own.includes(key))
            .forEach(([key, value]) => SafqahFields.addSpecRow(rows, keyLabel, valueLabel, key, value));
        document.getElementById('editAddSpec').addEventListener('click', () => SafqahFields.addSpecRow(rows, keyLabel, valueLabel));

        document.querySelectorAll('input[name="listing_type"]').forEach(r => r.addEventListener('change', toggle));
        category.addEventListener('change', () => {
            SafqahFields.fillSubcategories(subcategory, category.value, subPlaceholder);
            toggle();
        });
        subcategory.addEventListener('change', fields);
        toggle();
    })();
</script>
@endpush
@endsection
