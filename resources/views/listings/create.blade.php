@extends('layouts.app')

@section('title', __('أضف إعلانك الجديد | صفقه Safqah'))

@section('content')

<div class="max-w-4xl mx-auto px-4 py-10">
    
    <!-- Header -->
    <div class="text-center mb-6">
        <div class="inline-flex items-center gap-2 bg-brand-50 text-brand-600 px-3.5 py-1.5 rounded-full text-xs font-bold mb-2">
            <i class="fa-solid fa-wand-magic-sparkles text-amber-500"></i>
            <span>{{ __('نظام الإضافة الذكي خطوة بخطوة') }}</span>
        </div>
        <h1 class="text-2xl md:text-3xl font-black text-slate-900" id="wizardHeaderTitle">{{ __('أضف إعلانك في صفقه Safqah') }}</h1>
        <p class="text-xs md:text-sm text-slate-500 mt-1 max-w-lg mx-auto">
            {{ __('اختر نوع الإعلان أولاً، ثم أكمل البيانات المخصصة لقسمك واختيارك، وأخيراً أضف الصور ووافق على الشروط') }}
        </p>
    </div>

    <!-- Step Indicator -->
    <div class="flex items-center justify-between max-w-xl mx-auto mb-8 px-2">
        <div class="flex items-center gap-2" id="stepInd1">
            <span class="w-8 h-8 rounded-full bg-brand-500 text-white flex items-center justify-center text-xs font-black shadow">1</span>
            <span class="text-xs font-bold text-slate-900">{{ __('نوع الإعلان') }}</span>
        </div>
        <div class="flex-1 h-1 bg-slate-200 mx-3 rounded-full overflow-hidden">
            <div id="stepBar1" class="h-full bg-brand-500 transition-all duration-300 w-0"></div>
        </div>
        <div class="flex items-center gap-2" id="stepInd2">
            <span class="w-8 h-8 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-xs font-black">2</span>
            <span class="text-xs font-bold text-slate-500">{{ __('القسم والمواصفات') }}</span>
        </div>
        <div class="flex-1 h-1 bg-slate-200 mx-3 rounded-full overflow-hidden">
            <div id="stepBar2" class="h-full bg-brand-500 transition-all duration-300 w-0"></div>
        </div>
        <div class="flex items-center gap-2" id="stepInd3">
            <span class="w-8 h-8 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-xs font-black">3</span>
            <span class="text-xs font-bold text-slate-500">{{ __('الصور والتعهد') }}</span>
        </div>
    </div>

    <!-- Main Card -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 md:p-8 shadow-sm">
        
        @if ($errors->any())
            <div class="bg-red-50 border-r-4 border-red-500 p-4 rounded-xl mb-6">
                <p class="text-xs font-bold text-red-800 mb-1">{{ __('يرجى تصحيح الأخطاء التالية:') }}</p>
                <ul class="list-disc list-inside text-xs text-red-700 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('listings.store') }}" method="POST" enctype="multipart/form-data" id="adWizardForm">
            @csrf
            <input type="hidden" name="wizard_submitted" value="1">

            <!-- ================= STEP 1: SELECT AD TYPE ================= -->
            <div id="wizardStep1" class="space-y-6">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-base font-black text-slate-900">{{ __('الخطوة 1: اختر نوع الإعلان الذي تريد نشره') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">{{ __('سيتم تخصيص الحقول (السعر / الراتب / الميزانية / المواصفات) تلقائياً حسب اختيارك') }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @php
                        $adTypes = [
                            ['value' => 'sale', 'title' => __('بيع'), 'sub' => __('عرض سيارة، عقار، هاتف أو أي سلعة للبيع'), 'icon' => 'fa-tag', 'color' => 'emerald'],
                            ['value' => 'wanted', 'title' => __('شراء (مطلوب)'), 'sub' => __('البحث عن سلعة معينة ترغب بشرائها'), 'icon' => 'fa-hand-holding-dollar', 'color' => 'amber'],
                            ['value' => 'rent', 'title' => __('أعرض للإيجار'), 'sub' => __('عندي عقار أو سيارة أو معدات وأريد تأجيرها'), 'icon' => 'fa-key', 'color' => 'blue'],
                            ['value' => 'rent_wanted', 'title' => __('أبحث عن إيجار'), 'sub' => __('أريد أن أستأجر شقة أو محلاً أو سيارة'), 'icon' => 'fa-house-chimney-user', 'color' => 'purple'],
                            ['value' => 'job_seek', 'title' => __('بحث عن وظيفة'), 'sub' => __('عرض خبراتك وسيرتك الذاتية والراتب المتوقع'), 'icon' => 'fa-user-tie', 'color' => 'indigo'],
                            ['value' => 'job_offer', 'title' => __('عرض عمل (توظيف)'), 'sub' => __('إعلان عن شاغر وظيفي ومواصفات والراتب المعروض'), 'icon' => 'fa-briefcase', 'color' => 'rose'],
                        ];
                        if ($categories->contains('slug', \App\Models\Listing::LOST_FOUND_CATEGORY)) {
                            $adTypes[] = ['value' => 'lost', 'title' => __('فقدت شيئاً'), 'sub' => __('أبحث عن غرض ضائع'), 'icon' => 'fa-magnifying-glass', 'color' => 'amber'];
                            $adTypes[] = ['value' => 'found', 'title' => __('وجدت شيئاً'), 'sub' => __('عثرت على غرض وأبحث عن صاحبه'), 'icon' => 'fa-hand-holding-heart', 'color' => 'emerald'];
                        }
                        $oldType = old('listing_type', 'sale');
                    @endphp

                    @foreach($adTypes as $t)
                        <label class="type-card relative flex flex-col p-4 rounded-2xl border-2 cursor-pointer transition hover:shadow-md {{ $oldType === $t['value'] ? 'border-brand-500 bg-rose-50/40' : 'border-slate-200 bg-white' }}">
                            <input type="radio" name="listing_type" value="{{ $t['value'] }}" {{ $oldType === $t['value'] ? 'checked' : '' }} class="sr-only ad-type-radio">
                            <div class="flex items-center justify-between mb-2">
                                <div class="w-10 h-10 rounded-xl bg-{{ $t['color'] }}-100 text-{{ $t['color'] }}-600 flex items-center justify-center text-lg">
                                    <i class="fa-solid {{ $t['icon'] }}"></i>
                                </div>
                                <span class="check-badge w-5 h-5 rounded-full border-2 flex items-center justify-center text-[10px] {{ $oldType === $t['value'] ? 'bg-brand-500 border-brand-500 text-white' : 'border-slate-300 text-transparent' }}">
                                    <i class="fa-solid fa-check"></i>
                                </span>
                            </div>
                            <h4 class="text-sm font-black text-slate-900">{{ $t['title'] }}</h4>
                            <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">{{ $t['sub'] }}</p>
                        </label>
                    @endforeach
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="button" onclick="goToStep(2)" class="bg-brand-500 hover:bg-brand-600 text-white font-black text-xs px-8 py-3 rounded-xl transition shadow-lg flex items-center gap-2">
                        <span>{{ __('التالي: اختيار القسم والتفاصيل') }}</span>
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>
                </div>
            </div>

            <!-- ================= STEP 2: CATEGORY + TAILORED FIELDS ================= -->
            <div id="wizardStep2" class="space-y-6 hidden">
                <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-black text-slate-900" id="step2Heading">{{ __('الخطوة 2: القسم والبيانات المخصصة') }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5" id="step2Subheading">{{ __('أكمل التفاصيل المناسبة لنوع إعلانك') }}</p>
                    </div>
                    <span id="selectedTypePill" class="px-3 py-1 rounded-full bg-brand-50 text-brand-700 text-xs font-black border border-brand-200">{{ __('بيع') }}</span>
                </div>

                <!-- Category & Subcategory -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-200/80">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('القسم الرئيسي') }} <span class="text-red-500">*</span></label>
                        <select name="category_id" id="categorySelect" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none cursor-pointer" required>
                            <option value="">{{ __('-- اختر القسم المناسب --') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" data-slug="{{ $category->slug }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name_ar }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('القسم الفرعي') }}</label>
                        <select name="subcategory_id" id="subcategorySelect" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none cursor-pointer">
                            <option value="">{{ __('-- اختر القسم الفرعي --') }}</option>
                        </select>
                    </div>
                </div>

                <!-- Title & Price/Salary/Budget -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1" id="titleLabel">{{ __('عنوان الإعلان') }} <span class="text-red-500">*</span></label>
                        <input type="text" name="title" id="titleInput" value="{{ old('title') }}" placeholder="{{ __('أدخل عنواناً واضحاً وجذاباً') }}"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:bg-white focus:outline-none" required>
                    </div>

                    <div id="priceBox">
                        <label class="block text-xs font-bold text-slate-700 mb-1" id="priceLabel">{{ __('السعر المطلوب') }} <span class="text-red-500">*</span></label>
                        <input type="number" step="any" name="price" id="priceInput" value="{{ old('price') }}" placeholder="{{ __('أدخل القيمة بالأرقام') }}"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none" required>
                    </div>

                    <div id="currencyBox">
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('العملة وخيار التفاوض') }} <span class="text-red-500">*</span></label>
                        <div class="flex gap-4 items-center pt-2">
                            <label class="flex items-center gap-1.5 text-xs font-bold cursor-pointer">
                                <input type="radio" name="currency" value="SYP" {{ old('currency', 'SYP') === 'SYP' ? 'checked' : '' }} class="text-brand-500">
                                <span>{{ __('ليرة سورية (ل.س)') }}</span>
                            </label>
                            <label class="flex items-center gap-1.5 text-xs font-bold cursor-pointer">
                                <input type="radio" name="currency" value="USD" {{ old('currency') === 'USD' ? 'checked' : '' }} class="text-brand-500">
                                <span>{{ __('دولار أمريكي ($)') }}</span>
                            </label>
                            <label class="flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer mr-auto">
                                <input type="checkbox" name="is_negotiable" value="1" {{ old('is_negotiable') ? 'checked' : '' }} class="rounded text-brand-500">
                                <span class="font-bold text-emerald-700">{{ __('قابل للتفاوض') }}</span>
                            </label>
                        </div>
                    </div>
                </div>

                <p id="foundNote" class="hidden text-xs font-bold text-amber-900 bg-amber-50 border border-amber-200 rounded-2xl p-3">{{ __('للأمان: لا تذكر كل تفاصيل ما وجدته ولا تنشر صور الوثائق. اطلب من صاحبه وصفه ليثبت أنه له.') }}</p>

                <!-- Condition (Hidden for Jobs / Rent-Wanted when irrelevant, defaulted automatically) -->
                <div id="conditionBox">
                    <label class="block text-xs font-bold text-slate-700 mb-2" id="conditionLabel">{{ __('حالة القطعة (جديد أم مستعمل)') }} <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-2 gap-4">
                        <label class="relative flex items-center p-3 rounded-2xl border cursor-pointer border-slate-200 hover:bg-slate-50 transition">
                            <input type="radio" name="condition" value="new" {{ old('condition') === 'new' ? 'checked' : '' }} class="text-emerald-600 focus:ring-emerald-500">
                            <div class="mr-3">
                                <span class="block text-xs font-bold text-slate-900">{{ __('جديد بالكامل (زيرو)') }}</span>
                                <span class="block text-[10px] text-slate-500">{{ __('سلعة جديدة غير مستخدمة') }}</span>
                            </div>
                        </label>
                        <label class="relative flex items-center p-3 rounded-2xl border cursor-pointer border-slate-200 hover:bg-slate-50 transition">
                            <input type="radio" name="condition" value="used" {{ old('condition', 'used') === 'used' ? 'checked' : '' }} class="text-blue-600 focus:ring-blue-500">
                            <div class="mr-3">
                                <span class="block text-xs font-bold text-slate-900">{{ __('مستعمل') }}</span>
                                <span class="block text-[10px] text-slate-500">{{ __('حالة ممتازة أو جيدة') }}</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Dynamic Type & Category Specific Fields -->
                <div id="dynamicFieldsContainer" class="bg-amber-50/50 border border-amber-200/80 rounded-2xl p-4 space-y-3">
                    <h4 class="text-xs font-black text-amber-900 flex items-center gap-1.5">
                        <i class="fa-solid fa-sliders text-brand-500"></i>
                        <span id="dynamicFieldsTitle">{{ __('حقول مخصصة لنوع الإعلان والقسم') }}</span>
                    </h4>
                    <div id="dynamicFieldsGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs"></div>
                </div>

                <!-- Custom Extra Specs -->
                <div>
                    <div class="flex justify-between items-center mb-2">
                        <label class="block text-xs font-bold text-slate-700">{{ __('مواصفات إضافية أخرى (اختياري)') }}</label>
                        <button type="button" id="addSpecBtn" class="text-xs font-bold text-brand-500 hover:underline flex items-center gap-1">
                            <i class="fa-solid fa-plus"></i> {{ __('إضافة صف مواصفة') }}
                        </button>
                    </div>
                    <div id="specsContainer" class="space-y-2"></div>
                </div>

                <!-- Location & Contact -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('المحافظة السورية') }} <span class="text-red-500">*</span></label>
                        <select name="governorate_id" id="governorateSelect" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none cursor-pointer" required>
                            <option value="">{{ __('-- اختر المحافظة --') }}</option>
                            @foreach($governorates as $gov)
                                <option value="{{ $gov->id }}" {{ old('governorate_id') == $gov->id ? 'selected' : '' }}>
                                    {{ $gov->local_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('المنطقة / المدينة') }}</label>
                        <select name="region_id" id="regionSelect" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none cursor-pointer">
                            <option value="">{{ __('-- اختر المنطقة --') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('الحي') }}</label>
                        <input type="text" name="district_name" value="{{ old('district_name') }}" placeholder="{{ __('مثال: الميدان، الفيلات...') }}"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('تفاصيل العنوان') }}</label>
                        <input type="text" name="street_address" value="{{ old('street_address') }}" placeholder="{{ __('اسم الشارع أو أقرب معلم...') }}"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('رقم الهاتف للتواصل') }}</label>
                        <input type="text" name="phone" value="{{ old('phone', auth()->user()->phone) }}" placeholder="09xxxxxxxx"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('رقم الواتساب') }}</label>
                        <input type="text" name="whatsapp" value="{{ old('whatsapp', auth()->user()->whatsapp) }}" placeholder="09xxxxxxxx"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    </div>
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('الوصف الكامل والملاحظات') }} <span class="text-red-500">*</span></label>
                    <textarea name="description" id="descInput" rows="4" placeholder="{{ __('اكتب كافة التفاصيل التي تهم الطرف الآخر (15 حرفاً على الأقل)...') }}"
                              class="w-full bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs focus:ring-2 focus:ring-brand-500 focus:bg-white focus:outline-none leading-relaxed" required>{{ old('description') }}</textarea>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-between gap-3">
                    <button type="button" onclick="goToStep(1)" class="px-6 py-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition flex items-center gap-2">
                        <i class="fa-solid fa-arrow-right"></i>
                        <span>{{ __('السابق') }}</span>
                    </button>
                    <button type="button" onclick="validateAndGoStep3()" class="bg-brand-500 hover:bg-brand-600 text-white font-black text-xs px-8 py-3 rounded-xl transition shadow-lg flex items-center gap-2">
                        <span>{{ __('التالي: الصور والموافقة') }}</span>
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>
                </div>
            </div>

            <!-- ================= STEP 3: IMAGES & DISCLAIMER AGREEMENT ================= -->
            <div id="wizardStep3" class="space-y-6 hidden">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-base font-black text-slate-900">{{ __('الخطوة 3: اختيار الصور والموافقة على المسؤولية') }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5" id="step3ImageHint">{{ __('أضف صوراً واضحة لزيادة سرعة التفاعل مع إعلانك') }}</p>
                </div>

                <!-- Images Upload -->
                <div class="border-2 border-dashed border-slate-300 hover:border-brand-500 rounded-2xl p-6 text-center transition bg-slate-50/50">
                    <input type="file" name="images[]" id="imagesInput" multiple accept="image/jpeg,image/png,image/webp" class="hidden">
                    <label for="imagesInput" class="cursor-pointer block">
                        <div class="w-14 h-14 bg-brand-50 text-brand-600 rounded-2xl flex items-center justify-center mx-auto mb-3 text-2xl shadow-sm">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                        </div>
                        <p class="text-xs font-bold text-slate-800 mb-1">{{ __('اضغط هنا لاختيار الصور (حتى 10 صور)') }}</p>
                        <p class="text-[11px] text-slate-600">{{ __('صيغ مسموحة: JPG, PNG, WEBP') }}</p>
                    </label>
                    <div id="imagesPreview" class="flex flex-wrap gap-3 mt-4 justify-center"></div>
                </div>

                <!-- Comments Option -->
                <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                    <input type="hidden" name="allow_comments" value="0">
                        <input type="checkbox" name="allow_comments" value="1" {{ old('allow_comments', '1') ? 'checked' : '' }} class="rounded text-brand-500">
                    <span>{{ __('السماح للمستخدمين بكتابة تعليقات واستفسارات على هذا الإعلان') }}</span>
                </label>

                <!-- Mandatory Legal Disclaimer Agreement -->
                <div class="bg-rose-50 border-2 border-rose-200 rounded-2xl p-5 space-y-3">
                    <div class="flex items-center gap-2 text-rose-800 font-black text-xs">
                        <i class="fa-solid fa-shield-halved text-base"></i>
                        <span>{{ __('إقرار إخلاء المسؤولية والتعهد القانوني للمعلن') }}</span>
                    </div>
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="terms_accepted" id="termsAcceptedCheckbox" value="1" class="mt-0.5 w-5 h-5 rounded text-brand-600 focus:ring-brand-500" required>
                        <span class="text-xs text-slate-800 leading-relaxed font-bold">
                            {{ __('أقر وأتعهد أنا المعلن/البائع بأنني المسؤول الوحيد والمباشر عن صحة المعلومات وجودة المعروض وتفاصيل الإعلان، وأن منصة وموقع') }} <strong class="text-brand-600">{{ __('صفقه Safqah') }}</strong> {{ __('وسيط عرض إلكتروني فقط ولا يتحمل أي مسؤولية قانونية أو مالية أو مادية تجاه أي طرف.') }}
                        </span>
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-between gap-3">
                    <button type="button" onclick="goToStep(2)" class="px-6 py-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition flex items-center gap-2">
                        <i class="fa-solid fa-arrow-right"></i>
                        <span>{{ __('السابق') }}</span>
                    </button>
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs px-8 py-3 rounded-xl transition shadow-lg flex items-center gap-2">
                        <i class="fa-solid fa-check-double"></i>
                        <span>{{ __('الموافقة ونشر الإعلان الآن') }}</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
@php
    $jsText = [
        '-- اختر القسم الفرعي --',
        '-- اختر المنطقة --',
        '-- اختر المنطقة / المدينة --',
        'أوتوماتيك',
        'إكساء سوبر ديلوكس',
        'ارفع صورة واحدة على الأقل للسلعة المعروضة للبيع (حتى 10 صور).',
        'ارفع صورة واحدة على الأقل للعقار أو الشيء المعروض للإيجار.',
        'أبحث عن إيجار',
        'اسم الخاصية',
        'اسم الشركة / الجهة',
        'اسم القطعة أو السلعة المعروضة للبيع *',
        'البطارية والملحقات',
        'التأمين المسترد',
        'الرئيسية',
        'الراتب المتوقع *',
        'الراتب المعروض *',
        'السعر المطلوب *',
        'الصور اختيارية في طلبات الشراء (يمكنك إضافة صورة توضيحية إن وجدت).',
        'الصور اختيارية لطلبات الاستئجار.',
        'الطابق',
        'الفرش والجاهزية',
        'القيمة',
        'اللغات والمهارات',
        'المؤهل العلمي / المهاري',
        'المؤهل المطلوب',
        'الماركة والموديل',
        'المساحة (م²)',
        'المسمى الوظيفي أو التخصص المطلوب *',
        'المسمى الوظيفي الشاغر *',
        'الممشى (كم)',
        'المواصفات المطلوبة',
        'الميزانية المتوقعة للشراء *',
        'بحث عن وظيفة',
        'بنزين',
        'بيع',
        'أعرض للإيجار',
        'تعذر تحميل المناطق',
        'تيبترونيك',
        'جاري تحميل المناطق...',
        'دوام جزئي',
        'دوام كامل',
        'ديزل',
        'سعة التخزين والرام',
        'سنة الصنع / الموديل',
        'سنوات الخبرة',
        'سنوات الخبرة المطلوبة',
        'سنوي',
        'شراء (مطلوب)',
        'شهري',
        'طريقة الدفع المفضلة',
        'عادي',
        'عدد الأشخاص / الغرض',
        'عدد الغرف',
        'عدد القطع والأبعاد',
        'عرض عمل (توظيف)',
        'عمل حر',
        'عن بُعد (Remote)',
        'عنوان العقار أو السلعة المعروضة للإيجار *',
        'عنوان طلب الاستئجار *',
        'غير مفروش (على العظم/بلاط)',
        'قيمة الإيجار المطلوب *',
        'كهرباء',
        'ما الذي تبحث عن شرائه؟ *',
        'مثال: 140 م²',
        'مثال: 2022',
        'مثال: 256GB / 8GB RAM',
        'مثال: 3 سنوات',
        'مثال: 3 غرف وصالون',
        'مثال: 45,000 كم',
        'مثال: Samsung S24 / iPhone 15',
        'مثال: إجازة في الاقتصاد / دبلوم برمجة',
        'مثال: إكسل متقدم، لغة إنجليزية',
        'مثال: الطابق الثاني مع مصعد',
        'مثال: الكرتونة والشاحن الأصلي',
        'مثال: زان، قماش تركي',
        'مثال: سنتان على الأقل / حديث تخرج',
        'مثال: شركة النور للتجارة',
        'مثال: شقة مفروشة للإيجار في المالكي 3 غرف وصالون...',
        'مثال: شهادة جامعية أو خبرة عملية',
        'مثال: شهر واحد أو لا يوجد',
        'مثال: طقم 7 مقاعد',
        'مثال: عائلة صغيرة، مكتب شركة...',
        'مثال: لون معين، موديل 2020 فما فوق',
        'مثال: محاسب مالي بخبرة 5 سنوات، أو مبرمج تطبيقات، سائق...',
        'مثال: مطلوب سيارة كيا فورتي نظيفة أو لابتوب برمجة...',
        'مثال: مطلوب شقة سكنية أو مكتب للاستئجار السنوي...',
        'مثال: مطلوب موظف مبيعات لشركة تجارية، أو محاسب بدوام كامل...',
        'مثال: نقدي فوري عند المعاينة',
        'مثال: هيونداي توسان 2023 خالية العلام، أو آيفون 16 برو...',
        'مدة الإيجار',
        'مدة الإيجار المطلوبة',
        'معاينة الصورة المرفوعة',
        'مفروش بالكامل',
        'موسمي',
        'ميزانية الإيجار المتوقعة *',
        'ناقل الحركة',
        'نظام ورديات',
        'نوع الخشب / الخامة',
        'نوع الدوام',
        'نوع الدوام المطلوب',
        'نوع الوقود',
        'هايبرد',
        'يرجى إدخال السعر أو الراتب أو الميزانية',
        'يرجى اختيار القسم الرئيسي أولاً',
        'يرجى اختيار المحافظة السورية',
        'يرجى كتابة عنوان واضح (5 أحرف على الأقل)',
        'يرجى كتابة وصف تفصيلي (15 حرفاً على الأقل)',
        'يمكنك رفع شعار الشركة أو صورة بوستر الوظيفة (اختياري).',
        'يمكنك رفع صورة السيرة الذاتية أو شهادة الخبرة (اختياري).',
        'يومي',
        'مثال: 500 م² أو 4 دونم',
        'نوع الأرض',
        'سكنية',
        'زراعية',
        'مزرعة',
        'تجارية',
        'صناعية',
        'نوع الملكية',
        'طابو أخضر',
        'أسهم',
        'حكم محكمة',
        'كاتب عدل',
        'وكالة',
        'غير ذلك',
        'الإكساء والجاهزية',
        'جاهز',
        'على العظم',
        'يحتاج ترميم',
        'الخدمات المتوفرة',
        'مثال: كهرباء، ماء، مدخل شاحنات',
        'القطعة متوافقة مع',
        'مثال: كيا ريو 2012',
        'سعة المحرك',
        'مثال: 150 سي سي',
        'الطول (م)',
        'مثال: 6 أمتار',
        'حجم الشاشة',
        'مثال: 55 بوصة',
        'القدرة / السعة',
        'مثال: لوح 550 واط أو بطارية 200 أمبير',
        'فقدت شيئاً',
        'وجدت شيئاً',
        'ماذا فقدت؟ *',
        'ماذا وجدت؟ *',
        'مثال: فقدت محفظة سوداء في ساحة المحافظة',
        'مثال: وجدت مفاتيح سيارة قرب الجامعة',
        'مكان الفقدان',
        'تاريخ الفقدان',
        'علامات مميزة',
        'مكان العثور',
        'تاريخ العثور',
        'مثال: قرب ساحة المحافظة',
        'مثال: 20 كانون الأول',
        'مثال: ميدالية زرقاء',
        'الصور اختيارية، وتساعد على التعرف على الغرض.',
        'الصور اختيارية. لا تنشر صور الوثائق الشخصية.',
    ];
    $jsText = collect($jsText)->mapWithKeys(fn ($text) => [$text => __($text)]);
@endphp
<script>
    const uiText = @json($jsText);
    const tx = text => uiText[text] ?? text;
    const localName = row => @json(app()->getLocale() === 'en') && row.name_en ? row.name_en : row.name_ar;
    const categoriesData = @json($categories);
    const categorySelect = document.getElementById('categorySelect');
    const subcategorySelect = document.getElementById('subcategorySelect');
    const governorateSelect = document.getElementById('governorateSelect');
    const regionSelect = document.getElementById('regionSelect');

    const typeMeta = {
        sale: {
            label: 'بيع',
            titleLabel: 'اسم القطعة أو السلعة المعروضة للبيع *',
            titlePlaceholder: 'مثال: هيونداي توسان 2023 خالية العلام، أو آيفون 16 برو...',
            priceLabel: 'السعر المطلوب *',
            showCondition: true,
            requireImages: true,
            imageHint: 'ارفع صورة واحدة على الأقل للسلعة المعروضة للبيع (حتى 10 صور).',
            fields: []
        },
        wanted: {
            label: 'شراء (مطلوب)',
            titleLabel: 'ما الذي تبحث عن شرائه؟ *',
            titlePlaceholder: 'مثال: مطلوب سيارة كيا فورتي نظيفة أو لابتوب برمجة...',
            priceLabel: 'الميزانية المتوقعة للشراء *',
            showCondition: true,
            requireImages: false,
            imageHint: 'الصور اختيارية في طلبات الشراء (يمكنك إضافة صورة توضيحية إن وجدت).',
            fields: [
                { key: 'المواصفات المطلوبة', placeholder: 'مثال: لون معين، موديل 2020 فما فوق' },
                { key: 'طريقة الدفع المفضلة', placeholder: 'مثال: نقدي فوري عند المعاينة' }
            ]
        },
        rent: {
            label: 'أعرض للإيجار',
            titleLabel: 'عنوان العقار أو السلعة المعروضة للإيجار *',
            titlePlaceholder: 'مثال: شقة مفروشة للإيجار في المالكي 3 غرف وصالون...',
            priceLabel: 'قيمة الإيجار المطلوب *',
            showCondition: false,
            requireImages: true,
            imageHint: 'ارفع صورة واحدة على الأقل للعقار أو الشيء المعروض للإيجار.',
            fields: [
                { key: 'مدة الإيجار', type: 'select', options: ['شهري', 'يومي', 'سنوي', 'موسمي'] },
                { key: 'التأمين المسترد', placeholder: 'مثال: شهر واحد أو لا يوجد' }
            ]
        },
        rent_wanted: {
            label: 'أبحث عن إيجار',
            titleLabel: 'عنوان طلب الاستئجار *',
            titlePlaceholder: 'مثال: مطلوب شقة سكنية أو مكتب للاستئجار السنوي...',
            priceLabel: 'ميزانية الإيجار المتوقعة *',
            showCondition: false,
            requireImages: false,
            imageHint: 'الصور اختيارية لطلبات الاستئجار.',
            fields: [
                { key: 'مدة الإيجار المطلوبة', type: 'select', options: ['شهري', 'يومي', 'سنوي'] },
                { key: 'عدد الأشخاص / الغرض', placeholder: 'مثال: عائلة صغيرة، مكتب شركة...' }
            ]
        },
        job_seek: {
            label: 'بحث عن وظيفة',
            titleLabel: 'المسمى الوظيفي أو التخصص المطلوب *',
            titlePlaceholder: 'مثال: محاسب مالي بخبرة 5 سنوات، أو مبرمج تطبيقات، سائق...',
            priceLabel: 'الراتب المتوقع *',
            showCondition: false,
            requireImages: false,
            imageHint: 'يمكنك رفع صورة السيرة الذاتية أو شهادة الخبرة (اختياري).',
            fields: [
                { key: 'نوع الدوام المطلوب', type: 'select', options: ['دوام كامل', 'دوام جزئي', 'عن بُعد (Remote)', 'عمل حر'] },
                { key: 'سنوات الخبرة', placeholder: 'مثال: 3 سنوات' },
                { key: 'المؤهل العلمي / المهاري', placeholder: 'مثال: إجازة في الاقتصاد / دبلوم برمجة' },
                { key: 'اللغات والمهارات', placeholder: 'مثال: إكسل متقدم، لغة إنجليزية' }
            ]
        },
        job_offer: {
            label: 'عرض عمل (توظيف)',
            titleLabel: 'المسمى الوظيفي الشاغر *',
            titlePlaceholder: 'مثال: مطلوب موظف مبيعات لشركة تجارية، أو محاسب بدوام كامل...',
            priceLabel: 'الراتب المعروض *',
            showCondition: false,
            requireImages: false,
            imageHint: 'يمكنك رفع شعار الشركة أو صورة بوستر الوظيفة (اختياري).',
            fields: [
                { key: 'اسم الشركة / الجهة', placeholder: 'مثال: شركة النور للتجارة' },
                { key: 'نوع الدوام', type: 'select', options: ['دوام كامل', 'دوام جزئي', 'عن بُعد (Remote)', 'نظام ورديات'] },
                { key: 'سنوات الخبرة المطلوبة', placeholder: 'مثال: سنتان على الأقل / حديث تخرج' },
                { key: 'المؤهل المطلوب', placeholder: 'مثال: شهادة جامعية أو خبرة عملية' }
            ]
        }
    };

    typeMeta.lost = {
        label: 'فقدت شيئاً', titleLabel: 'ماذا فقدت؟ *', titlePlaceholder: 'مثال: فقدت محفظة سوداء في ساحة المحافظة',
        priceLabel: 'السعر المطلوب *', showCondition: false, requireImages: false,
        imageHint: 'الصور اختيارية، وتساعد على التعرف على الغرض.',
        fields: [
            { key: 'مكان الفقدان', placeholder: 'مثال: قرب ساحة المحافظة' },
            { key: 'تاريخ الفقدان', placeholder: 'مثال: 20 كانون الأول' },
            { key: 'علامات مميزة', placeholder: 'مثال: ميدالية زرقاء' }
        ]
    };
    typeMeta.found = {
        label: 'وجدت شيئاً', titleLabel: 'ماذا وجدت؟ *', titlePlaceholder: 'مثال: وجدت مفاتيح سيارة قرب الجامعة',
        priceLabel: 'السعر المطلوب *', showCondition: false, requireImages: false,
        imageHint: 'الصور اختيارية. لا تنشر صور الوثائق الشخصية.',
        fields: [
            { key: 'مكان العثور', placeholder: 'مثال: قرب ساحة المحافظة' },
            { key: 'تاريخ العثور', placeholder: 'مثال: 20 كانون الأول' }
        ]
    };
    const lostFoundTypes = @json(\App\Models\Listing::LOST_FOUND_TYPES);
    const lostFoundSlug = @json(\App\Models\Listing::LOST_FOUND_CATEGORY);

    // «فقدت/وجدت» يختاران قسم المفقودات، وبقية الأنواع تخفيه
    function syncLostFoundCategory() {
        const lostFound = lostFoundTypes.includes(getSelectedType());
        let changed = false;
        Array.from(categorySelect.options).forEach(opt => {
            if (!opt.value) return;
            const allowed = (opt.getAttribute('data-slug') === lostFoundSlug) === lostFound;
            opt.hidden = opt.disabled = !allowed;
            if (lostFound && allowed && categorySelect.value !== opt.value) { categorySelect.value = opt.value; changed = true; }
            if (!allowed && opt.selected) { categorySelect.value = ''; changed = true; }
        });
        if (changed) categorySelect.dispatchEvent(new Event('change'));
    }

    const categorySpecificFields = {
        'cars-vehicles': [
            { key: 'سنة الصنع / الموديل', placeholder: 'مثال: 2022' },
            { key: 'الممشى (كم)', placeholder: 'مثال: 45,000 كم' },
            { key: 'ناقل الحركة', type: 'select', options: ['أوتوماتيك', 'عادي', 'تيبترونيك'] },
            { key: 'نوع الوقود', type: 'select', options: ['بنزين', 'ديزل', 'هايبرد', 'كهرباء'] }
        ],
        // قبل اختيار القسم الفرعي لا نسأل إلا عما يصلح لكل العقارات
        'real-estate': [
            { key: 'المساحة (م²)', placeholder: 'مثال: 140 م²' }
        ],
        'electronics': [
            { key: 'الماركة والموديل', placeholder: 'مثال: Samsung S24 / iPhone 15' },
            { key: 'سعة التخزين والرام', placeholder: 'مثال: 256GB / 8GB RAM' },
            { key: 'البطارية والملحقات', placeholder: 'مثال: الكرتونة والشاحن الأصلي' }
        ],
        'furniture-decor': [
            { key: 'نوع الخشب / الخامة', placeholder: 'مثال: زان، قماش تركي' },
            { key: 'عدد القطع والأبعاد', placeholder: 'مثال: طقم 7 مقاعد' }
        ]
    };

    // حقول القسم الفرعي تحل محل حقول القسم الرئيسي حتى لا تُسأل الأرض عن عدد الغرف
    const subcategorySpecificFields = {
        'apartments-sale': [{ key: 'المساحة (م²)', placeholder: 'مثال: 140 م²' }, { key: 'عدد الغرف', placeholder: 'مثال: 3 غرف وصالون' }, { key: 'الطابق', placeholder: 'مثال: الطابق الثاني مع مصعد' }, { key: 'الفرش والجاهزية', type: 'select', options: ['مفروش بالكامل', 'غير مفروش (على العظم/بلاط)', 'إكساء سوبر ديلوكس'] }],
        'apartments-rent': [{ key: 'المساحة (م²)', placeholder: 'مثال: 140 م²' }, { key: 'عدد الغرف', placeholder: 'مثال: 3 غرف وصالون' }, { key: 'الطابق', placeholder: 'مثال: الطابق الثاني مع مصعد' }, { key: 'الفرش والجاهزية', type: 'select', options: ['مفروش بالكامل', 'غير مفروش (على العظم/بلاط)', 'إكساء سوبر ديلوكس'] }],
        'houses-villas': [{ key: 'المساحة (م²)', placeholder: 'مثال: 140 م²' }, { key: 'عدد الغرف', placeholder: 'مثال: 3 غرف وصالون' }, { key: 'الطابق', placeholder: 'مثال: الطابق الثاني مع مصعد' }, { key: 'الفرش والجاهزية', type: 'select', options: ['مفروش بالكامل', 'غير مفروش (على العظم/بلاط)', 'إكساء سوبر ديلوكس'] }],
        'lands-farms': [{ key: 'المساحة (م²)', placeholder: 'مثال: 500 م² أو 4 دونم' }, { key: 'نوع الأرض', type: 'select', options: ['سكنية', 'زراعية', 'مزرعة', 'تجارية', 'صناعية'] }, { key: 'نوع الملكية', type: 'select', options: ['طابو أخضر', 'أسهم', 'حكم محكمة', 'كاتب عدل', 'وكالة', 'غير ذلك'] }],
        'commercial-offices': [{ key: 'المساحة (م²)', placeholder: 'مثال: 140 م²' }, { key: 'الطابق', placeholder: 'مثال: الطابق الثاني مع مصعد' }, { key: 'الإكساء والجاهزية', type: 'select', options: ['جاهز', 'على العظم', 'يحتاج ترميم'] }],
        'warehouses': [{ key: 'المساحة (م²)', placeholder: 'مثال: 500 م² أو 4 دونم' }, { key: 'الخدمات المتوفرة', placeholder: 'مثال: كهرباء، ماء، مدخل شاحنات' }],
        'auto-parts': [{ key: 'القطعة متوافقة مع', placeholder: 'مثال: كيا ريو 2012' }],
        'special-plates': [],
        'motorcycles': [{ key: 'سنة الصنع / الموديل', placeholder: 'مثال: 2022' }, { key: 'الممشى (كم)', placeholder: 'مثال: 45,000 كم' }, { key: 'سعة المحرك', placeholder: 'مثال: 150 سي سي' }],
        'boats-marine': [{ key: 'سنة الصنع / الموديل', placeholder: 'مثال: 2022' }, { key: 'الطول (م)', placeholder: 'مثال: 6 أمتار' }],
        'tvs-screens': [{ key: 'الماركة والموديل', placeholder: 'مثال: Samsung S24 / iPhone 15' }, { key: 'حجم الشاشة', placeholder: 'مثال: 55 بوصة' }],
        'solar-energy': [{ key: 'الماركة والموديل', placeholder: 'مثال: Samsung S24 / iPhone 15' }, { key: 'القدرة / السعة', placeholder: 'مثال: لوح 550 واط أو بطارية 200 أمبير' }],
        'home-appliances': [{ key: 'الماركة والموديل', placeholder: 'مثال: Samsung S24 / iPhone 15' }],
        'cameras': [{ key: 'الماركة والموديل', placeholder: 'مثال: Samsung S24 / iPhone 15' }],
        'video-games': [{ key: 'الماركة والموديل', placeholder: 'مثال: Samsung S24 / iPhone 15' }],
    };

    function getSelectedType() {
        const checked = document.querySelector('input[name="listing_type"]:checked');
        return checked ? checked.value : 'sale';
    }

    function updateTypeCardsUI() {
        document.querySelectorAll('.type-card').forEach(card => {
            const radio = card.querySelector('.ad-type-radio');
            const badge = card.querySelector('.check-badge');
            if (radio.checked) {
                card.classList.add('border-brand-500', 'bg-rose-50/40');
                card.classList.remove('border-slate-200', 'bg-white');
                badge.classList.add('bg-brand-500', 'border-brand-500', 'text-white');
                badge.classList.remove('border-slate-300', 'text-transparent');
            } else {
                card.classList.remove('border-brand-500', 'bg-rose-50/40');
                card.classList.add('border-slate-200', 'bg-white');
                badge.classList.remove('bg-brand-500', 'border-brand-500', 'text-white');
                badge.classList.add('border-slate-300', 'text-transparent');
            }
        });
        syncLostFoundCategory();
        applyTailoredFields();
    }

    function applyTailoredFields() {
        const type = getSelectedType();
        const meta = typeMeta[type] || typeMeta.sale;
        const selectedCatOpt = categorySelect.options[categorySelect.selectedIndex];
        const catSlug = selectedCatOpt ? (selectedCatOpt.getAttribute('data-slug') || '') : '';

        document.getElementById('selectedTypePill').textContent = tx(meta.label);
        document.getElementById('titleLabel').textContent = tx(meta.titleLabel);
        document.getElementById('titleInput').placeholder = tx(meta.titlePlaceholder);
        document.getElementById('priceLabel').textContent = tx(meta.priceLabel);
        const noConditionCategories = @json(\App\Models\Listing::NO_CONDITION_CATEGORIES);
        document.getElementById('conditionBox').style.display = meta.showCondition && !noConditionCategories.includes(catSlug) ? 'block' : 'none';
        document.getElementById('step3ImageHint').textContent = tx(meta.imageHint);
        document.getElementById('imagesInput').required = meta.requireImages;

        // Combine type fields + category fields (avoid category fields for job types if job category already has them)
        const lostFound = lostFoundTypes.includes(type);
        const priceInput = document.getElementById('priceInput');
        document.getElementById('priceBox').style.display = lostFound ? 'none' : '';
        document.getElementById('currencyBox').style.display = lostFound ? 'none' : '';
        document.getElementById('foundNote').classList.toggle('hidden', type !== 'found');
        if (lostFound) {
            priceInput.value = '0';
            priceInput.dataset.auto = '1';
        } else if (priceInput.dataset.auto) {
            priceInput.value = '';
            delete priceInput.dataset.auto;
        }

        let combinedFields = [...(meta.fields || [])];
        const subOpt = subcategorySelect.options[subcategorySelect.selectedIndex];
        const subSlug = subOpt ? (subOpt.getAttribute('data-slug') || '') : '';
        if (!['job_seek', 'job_offer'].includes(type)) {
            combinedFields = [...combinedFields, ...(subcategorySpecificFields[subSlug] ?? categorySpecificFields[catSlug] ?? [])];
        }

        const grid = document.getElementById('dynamicFieldsGrid');
        const container = document.getElementById('dynamicFieldsContainer');
        grid.innerHTML = '';

        if (combinedFields.length === 0) {
            container.style.display = 'none';
        } else {
            container.style.display = 'block';
            combinedFields.forEach(f => {
                const wrapper = document.createElement('div');
                const label = document.createElement('label');
                label.className = 'block text-xs font-bold text-slate-700 mb-1';
                label.textContent = tx(f.key);
                wrapper.appendChild(label);

                if (f.type === 'select') {
                    const sel = document.createElement('select');
                    sel.name = `dynamic_specs[${f.key}]`;
                    sel.className = 'w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs';
                    f.options.forEach(optText => {
                        const opt = document.createElement('option');
                        opt.value = optText;
                        opt.textContent = tx(optText);
                        sel.appendChild(opt);
                    });
                    wrapper.appendChild(sel);
                } else {
                    const inp = document.createElement('input');
                    inp.type = 'text';
                    inp.name = `dynamic_specs[${f.key}]`;
                    inp.placeholder = tx(f.placeholder || '');
                    inp.className = 'w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs';
                    wrapper.appendChild(inp);
                }
                grid.appendChild(wrapper);
            });
        }
    }

    function goToStep(step) {
        [1, 2, 3].forEach(s => {
            document.getElementById(`wizardStep${s}`).classList.toggle('hidden', s !== step);
            const badge = document.querySelector(`#stepInd${s} span:first-child`);
            const text = document.querySelector(`#stepInd${s} span:last-child`);
            if (s <= step) {
                badge.className = 'w-8 h-8 rounded-full bg-brand-500 text-white flex items-center justify-center text-xs font-black shadow';
                text.className = 'text-xs font-bold text-slate-900';
            } else {
                badge.className = 'w-8 h-8 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-xs font-black';
                text.className = 'text-xs font-bold text-slate-500';
            }
        });
        document.getElementById('stepBar1').style.width = step >= 2 ? '100%' : '0%';
        document.getElementById('stepBar2').style.width = step >= 3 ? '100%' : '0%';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function validateAndGoStep3() {
        const title = document.getElementById('titleInput').value.trim();
        const cat = categorySelect.value;
        const price = document.getElementById('priceInput').value.trim();
        const gov = governorateSelect.value;
        const desc = document.getElementById('descInput').value.trim();

        if (!cat) { alert(tx('يرجى اختيار القسم الرئيسي أولاً')); categorySelect.focus(); return; }
        if (title.length < 5) { alert(tx('يرجى كتابة عنوان واضح (5 أحرف على الأقل)')); document.getElementById('titleInput').focus(); return; }
        if (price === '') { alert(tx('يرجى إدخال السعر أو الراتب أو الميزانية')); document.getElementById('priceInput').focus(); return; }
        if (!gov) { alert(tx('يرجى اختيار المحافظة السورية')); governorateSelect.focus(); return; }
        if (desc.length < 15) { alert(tx('يرجى كتابة وصف تفصيلي (15 حرفاً على الأقل)')); document.getElementById('descInput').focus(); return; }

        goToStep(3);
    }

    document.querySelectorAll('.ad-type-radio').forEach(r => r.addEventListener('change', updateTypeCardsUI));

    categorySelect.addEventListener('change', function() {
        const catId = parseInt(this.value);
        subcategorySelect.innerHTML = '<option value="">' + tx('-- اختر القسم الفرعي --') + '</option>';
        const cat = categoriesData.find(c => c.id === catId);
        if (cat && cat.subcategories) {
            cat.subcategories.forEach(sub => {
                const opt = document.createElement('option');
                opt.value = sub.id;
                opt.setAttribute('data-slug', sub.slug);
                opt.textContent = localName(sub);
                subcategorySelect.appendChild(opt);
            });
        }
        applyTailoredFields();
    });

    subcategorySelect.addEventListener('change', applyTailoredFields);

    governorateSelect.addEventListener('change', function() {
        const govId = this.value;
        regionSelect.innerHTML = '<option value="">' + tx('جاري تحميل المناطق...') + '</option>';
        if (!govId) {
            regionSelect.innerHTML = '<option value="">' + tx('-- اختر المنطقة --') + '</option>';
            return;
        }
        fetch(`/locations/regions/${govId}`)
            .then(res => res.json())
            .then(regions => {
                regionSelect.innerHTML = '<option value="">' + tx('-- اختر المنطقة / المدينة --') + '</option>';
                regions.forEach(r => {
                    const opt = document.createElement('option');
                    opt.value = r.id;
                    opt.textContent = localName(r);
                    regionSelect.appendChild(opt);
                });
            })
            .catch(() => { regionSelect.innerHTML = '<option value="">' + tx('تعذر تحميل المناطق') + '</option>'; });
    });

    const imagesInput = document.getElementById('imagesInput');
    const imagesPreview = document.getElementById('imagesPreview');
    let selectedFiles = [];

    imagesInput.addEventListener('change', function() {
        if (this.files) {
            Array.from(this.files).forEach(file => {
                if (selectedFiles.length < 10) selectedFiles.push(file);
            });
            updateInputAndPreview();
        }
    });

    function updateInputAndPreview() {
        const dt = new DataTransfer();
        selectedFiles.forEach(file => dt.items.add(file));
        imagesInput.files = dt.files;
        imagesPreview.innerHTML = '';
        selectedFiles.forEach((file, index) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const div = document.createElement('div');
                div.className = 'w-24 h-24 rounded-2xl overflow-hidden border-2 border-slate-200 relative bg-slate-100 shadow-sm';
                div.innerHTML = `
                    <img src="${e.target.result}" alt="${tx('معاينة الصورة المرفوعة')}" class="w-full h-full object-cover">
                    ${index === 0 ? '<span class="absolute bottom-0 inset-x-0 bg-brand-500 text-white text-[9px] text-center font-bold py-0.5">' + tx('الرئيسية') + '</span>' : ''}
                    <button type="button" onclick="removeImage(${index})" class="absolute top-1.5 left-1.5 w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center text-xs shadow-md">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                `;
                imagesPreview.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
    }

    window.removeImage = function(index) {
        selectedFiles.splice(index, 1);
        updateInputAndPreview();
    };

    document.getElementById('addSpecBtn').addEventListener('click', function() {
        const container = document.getElementById('specsContainer');
        const div = document.createElement('div');
        div.className = 'grid grid-cols-2 gap-2 spec-row';
        div.innerHTML = `
            <input type="text" name="specs_keys[]" placeholder="${tx('اسم الخاصية')}" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
            <input type="text" name="specs_values[]" placeholder="${tx('القيمة')}" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
        `;
        container.appendChild(div);
    });

    // Init
    updateTypeCardsUI();
    updateTypeCardsUI();
</script>
@endpush

@endsection
