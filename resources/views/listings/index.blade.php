@extends('layouts.app')

@php
    $__cat = request('category') ? $categories->firstWhere('slug', request('category')) : null;
@endphp
@section('title', $__cat ? __('إعلانات :name للبيع والشراء في سوريا | صفقه Safqah', ['name' => $__cat->local_name]) : __('صفقه Safqah | استعراض والبحث في كافة السلع والبضائع المعروضة للبيع'))
@section('meta_description', $__cat ? __('تصفح إعلانات :name للبيع والشراء في سوريا على صفقه Safqah. فلتر حسب المحافظة والسعر والحالة وتواصل مع البائع مباشرة.', ['name' => $__cat->local_name]) : __('استعرض وابحث في الإعلانات المبوبة في سوريا حسب القسم والمحافظة والسعر والحالة على صفقه Safqah.'))

@section('content')

@php
    $typeFilter = (string) request('listing_type');
    $showCondition = in_array($typeFilter, ['', 'sale', 'wanted'], true)
        && !in_array(request('category'), \App\Models\Listing::NO_CONDITION_CATEGORIES, true);
    $countPhrase = match ($typeFilter) {
        'sale' => __('عدد إعلانات البيع'),
        'wanted' => __('عدد طلبات الشراء'),
        'rent' => __('عدد إعلانات الإيجار'),
        'rent_wanted' => __('عدد طلبات الاستئجار'),
        'job_offer' => __('عدد فرص العمل'),
        'job_seek' => __('عدد الباحثين عن عمل'),
        'lost' => __('عدد المفقودات'),
        'found' => __('عدد المعثور عليها'),
        default => __('عدد الإعلانات'),
    };
@endphp

<!-- Header Breadcrumb & Quick Title -->
<div class="bg-white border-b border-slate-200 py-4">
    <div class="max-w-7xl mx-auto px-4 flex flex-wrap justify-between items-center gap-2">
        <div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900">{{ __('سوق الإعلانات') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ __('تصفح وبحث متقدم في إعلانات البيع والشراء والإيجار والوظائف في كافة المحافظات') }}
            </p>
        </div>
        <div class="text-xs text-slate-500 flex items-center gap-1.5">
            <a href="{{ route('home') }}" class="hover:text-brand-500">{{ __('الرئيسية') }}</a>
            <span>/</span>
            <span class="text-slate-800 font-bold">{{ __('كافة الإعلانات') }}</span>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
        
        <!-- Sidebar Filters -->
        <div class="lg:col-span-1">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm sticky top-24">
                <div class="flex justify-between items-center pb-3 border-b border-slate-100 mb-4">
                    <h3 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-sliders text-brand-500"></i> {{ __('تصفية النتائج') }}
                    </h3>
                    @if(request()->anyFilled(['q', 'category', 'subcategory', 'condition', 'governorate_id', 'min_price', 'max_price', 'currency']))
                        <a href="{{ route('listings.index') }}" class="text-[11px] text-red-500 hover:underline font-bold">
                            {{ __('إلغاء الفلاتر') }}
                        </a>
                    @endif
                </div>

                <form action="{{ route('listings.index') }}" method="GET" class="space-y-4">
                    <!-- Search Text -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('كلمات البحث') }}</label>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث بالاسم أو المواصفة...') }}"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    </div>

                    <!-- Listing Type: Sale vs Wanted -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ __('نوع الإعلان') }}</label>
                        <div class="grid grid-cols-3 gap-1 bg-slate-100 p-1 rounded-xl text-center text-xs font-bold">
                            <label class="cursor-pointer">
                                <input type="radio" name="listing_type" value="" {{ !request('listing_type') ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm transition">
                                    {{ __('الكل') }}
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="listing_type" value="sale" {{ request('listing_type') == 'sale' ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:shadow-sm transition">
                                    {{ __('للبيع') }}
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="listing_type" value="wanted" {{ request('listing_type') == 'wanted' ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-amber-600 peer-checked:text-white peer-checked:shadow-sm transition">
                                    {{ __('مطلوب') }}
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="listing_type" value="rent" {{ request('listing_type') == 'rent' ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-teal-600 peer-checked:text-white peer-checked:shadow-sm transition">
                                    {{ __('معروض للإيجار') }}
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="listing_type" value="rent_wanted" {{ request('listing_type') == 'rent_wanted' ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:shadow-sm transition">
                                    {{ __('طلبات الإيجار') }}
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="listing_type" value="job_offer" {{ request('listing_type') == 'job_offer' ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-orange-600 peer-checked:text-white peer-checked:shadow-sm transition">
                                    {{ __('وظائف') }}
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="listing_type" value="job_seek" {{ request('listing_type') == 'job_seek' ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-sky-600 peer-checked:text-white peer-checked:shadow-sm transition">
                                    {{ __('باحث عن عمل') }}
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="listing_type" value="lost" {{ request('listing_type') == 'lost' ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-sky-600 peer-checked:text-white peer-checked:shadow-sm transition">
                                    {{ __('مفقودات') }}
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="listing_type" value="found" {{ request('listing_type') == 'found' ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-sky-600 peer-checked:text-white peer-checked:shadow-sm transition">
                                    {{ __('معثور عليها') }}
                                </div>
                            </label>
                        </div>
                    </div>

                    @if($showCondition)
                    <!-- Condition: New vs Used (الجديد من القديم) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ __('حالة السلعة') }}</label>
                        <div class="grid grid-cols-3 gap-1 bg-slate-100 p-1 rounded-xl text-center text-xs font-bold">
                            <label class="cursor-pointer">
                                <input type="radio" name="condition" value="" {{ !request('condition') ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm transition">
                                    {{ __('الكل') }}
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="condition" value="new" {{ request('condition') == 'new' ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:shadow-sm transition">
                                    {{ __('جديد') }}
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="condition" value="used" {{ request('condition') == 'used' ? 'checked' : '' }} class="peer hidden" onchange="this.form.submit()">
                                <div class="py-1.5 rounded-lg text-slate-600 peer-checked:bg-blue-600 peer-checked:text-white peer-checked:shadow-sm transition">
                                    {{ __('مستعمل') }}
                                </div>
                            </label>
                        </div>
                    </div>
                    @endif

                    <!-- Category -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('القسم الرئيسي') }}</label>
                        <select name="category" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none cursor-pointer" onchange="this.form.submit()">
                            <option value="">{{ __('كافة الأقسام') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->slug }}" {{ request('category') == $cat->slug ? 'selected' : '' }}>
                                    {{ $cat->local_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Governorate -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('المحافظة') }}</label>
                        <select name="governorate_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none cursor-pointer" onchange="this.form.submit()">
                            <option value="">{{ __('كافة المحافظات السورية') }}</option>
                            @foreach($governorates as $gov)
                                <option value="{{ $gov->id }}" {{ request('governorate_id') == $gov->id ? 'selected' : '' }}>
                                    {{ $gov->local_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Price Range & Currency -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('السعر والعملة') }}</label>
                        <div class="grid grid-cols-2 gap-2 mb-2">
                            <input type="number" name="min_price" value="{{ request('min_price') }}" placeholder="{{ __('من') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
                            <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="{{ __('إلى') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        </div>
                        <select name="currency" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
                            <option value="">{{ __('أي عملة (ل.س أو $)') }}</option>
                            <option value="SYP" {{ request('currency') == 'SYP' ? 'selected' : '' }}>{{ __('الليرة السورية (ل.س)') }}</option>
                            <option value="USD" {{ request('currency') == 'USD' ? 'selected' : '' }}>{{ __('الدولار الأمريكي ($)') }}</option>
                        </select>
                    </div>

                    <!-- Sort -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('الترتيب حسب') }}</label>
                        <select name="sort" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
                            <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>{{ __('الأحدث أولاً') }}</option>
                            <option value="price_low" {{ request('sort') == 'price_low' ? 'selected' : '' }}>{{ __('الأقل سعراً') }}</option>
                            <option value="price_high" {{ request('sort') == 'price_high' ? 'selected' : '' }}>{{ __('الأعلى سعراً') }}</option>
                            <option value="popular" {{ request('sort') == 'popular' ? 'selected' : '' }}>{{ __('الأكثر مشاهدة') }}</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs py-2.5 rounded-xl transition shadow flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-filter"></i>
                        <span>{{ __('تطبيق الفلاتر') }}</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Listings Content Area -->
        <div class="lg:col-span-3">
            <!-- Active Filters & Count Header -->
            <div class="bg-white p-4 rounded-2xl border border-slate-200 flex flex-wrap justify-between items-center gap-3 mb-6 shadow-sm">
                <div class="text-xs text-slate-600">
                    {{ $countPhrase }}: <strong class="text-slate-900 font-black">{{ $listings->total() }}</strong>
                </div>

                @if($alertCriteria)
                    @auth
                        <form method="POST" action="{{ route('saved-searches.store') }}">
                            @csrf
                            @foreach($alertCriteria as $name => $value)
                                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                            @endforeach
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white">
                                <i class="fa-solid fa-bell"></i> {{ __('نبّهني بالإعلانات الجديدة') }}
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-700">
                            <i class="fa-solid fa-bell"></i> {{ __('سجّل الدخول لتصلك تنبيهات هذا البحث') }}
                        </a>
                    @endauth
                @endif

                <!-- Condition Filter Pills -->
                @if($showCondition)
                <div class="flex items-center gap-2">
                    <span class="text-xs text-slate-600">{{ __('عرض:') }}</span>
                    <a href="{{ request()->fullUrlWithQuery(['condition' => null]) }}" class="px-2.5 py-1 rounded-lg text-xs font-bold {{ !request('condition') ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">{{ __('الكل') }}</a>
                    <a href="{{ request()->fullUrlWithQuery(['condition' => 'new']) }}" class="px-2.5 py-1 rounded-lg text-xs font-bold {{ request('condition') == 'new' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700' }}">{{ __('جديد') }}</a>
                    <a href="{{ request()->fullUrlWithQuery(['condition' => 'used']) }}" class="px-2.5 py-1 rounded-lg text-xs font-bold {{ request('condition') == 'used' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700' }}">{{ __('مستعمل') }}</a>
                </div>
                @endif
            </div>

            <!-- Listings Grid -->
            @if($listings->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    @foreach($listings as $item)
                        @include('components.listing-card', ['listing' => $item])
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="mt-8">
                    {{ $listings->links() }}
                </div>
            @else
                <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
                    <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center text-slate-400 text-2xl mx-auto mb-4">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                    <h3 class="text-base font-black text-slate-800 mb-1">{{ __('لم يتم العثور على نتائج') }}</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto mb-6">
                        {{ __('لم نجد أي إعلانات تطابق معايير البحث الحالية. جرب تغيير المحافظة أو تخفيف شروط البحث.') }}
                    </p>
                    <a href="{{ route('listings.index') }}" class="bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition shadow">
                        {{ __('إعادة ضبط البحث') }}
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

@endsection

