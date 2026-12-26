<!DOCTYPE html>
@php $isEn = app()->getLocale() === 'en'; @endphp
<html lang="{{ $isEn ? 'en' : 'ar' }}" dir="{{ $isEn ? 'ltr' : 'rtl' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="sitemap" type="application/xml" title="Sitemap" href="{{ route('sitemap') }}">
    <title>@yield('title', \App\Models\SiteSetting::get('site_name', __('صفقه Safqah')) . ' | ' . \App\Models\SiteSetting::get('site_slogan', __('سوق بيع وشراء السلع الجديدة والمستعملة في سوريا')))</title>

    {{-- SEO & Social meta --}}
    @php
        $__dec = fn ($v) => trim(html_entity_decode(strip_tags((string) $v), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $__siteName = \App\Models\SiteSetting::get('site_name', __('صفقه Safqah'));
        $__pageTitle = $__dec($__env->yieldContent('title')) ?: ($__siteName . ' | ' . \App\Models\SiteSetting::get('site_slogan', __('سوق بيع وشراء السلع الجديدة والمستعملة في سوريا')));
        $__desc = $__dec($__env->yieldContent('meta_description'))
            ?: __('صفقه Safqah: سوق سوري لبيع وشراء السلع الجديدة والمستعملة، من سيارات وعقارات ووظائف وخدمات. أضف إعلانك مجاناً وتواصل مع البائعين مباشرة.');
        $__desc = \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $__desc), 160);
        $__img = $__dec($__env->yieldContent('meta_image')) ?: asset('images/safqahicon.png');
        if (!\Illuminate\Support\Str::startsWith($__img, ['http://', 'https://'])) {
            $__img = url($__img);
        }
        $__page = (int) request('page', 1);
        $__canonical = url()->current() . ($__page > 1 ? '?page=' . $__page : '');
        if (app()->environment('production')) {
            $__canonical = preg_replace('#^http://#', 'https://', $__canonical);
            $__img = preg_replace('#^http://#', 'https://', $__img);
        }
        $__noindex = request()->is('admin*', 'dashboard', 'my-listings', 'notifications', 'login', 'register', 'verify-email', 'forgot-password', 'reset-password', 'auth/*', 'listings/create', 'listings/*/edit')
            || request()->filled('q');
    @endphp
    <meta name="description" content="{{ $__desc }}">
    <meta name="robots" content="{{ $__noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large' }}">
    <link rel="canonical" href="{{ $__canonical }}">
    <meta property="og:site_name" content="{{ __($__siteName) }}">
    <meta property="og:locale" content="{{ $isEn ? 'en_US' : 'ar_AR' }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $__pageTitle }}">
    <meta property="og:description" content="{{ $__desc }}">
    <meta property="og:url" content="{{ $__canonical }}">
    <meta property="og:image" content="{{ $__img }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $__pageTitle }}">
    <meta name="twitter:description" content="{{ $__desc }}">
    <meta name="twitter:image" content="{{ $__img }}">

    <!-- Browser Favicon -->
    @php
        $faviconPath = \App\Models\SiteSetting::get('site_favicon');
    @endphp
    @if($faviconPath)
        <link rel="icon" href="{{ Storage::disk('public')->url($faviconPath) }}">
    @else
        <link rel="icon" type="image/png" href="{{ asset('images/safqahicon.png') }}">
        <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @endif

    <!-- Google Fonts: Cairo & Tajawal -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">

    <!-- Alpine.js Core -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <!-- Tailwind CSS CDN with RTL support -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#fdf4f4',
                            100: '#fbe8e8',
                            500: '#8b1d30', // Mzad Qatar style deep maroon
                            600: '#751424',
                            700: '#5e0f1c',
                            800: '#480a14',
                        },
                        amber: {
                            400: '#fbbf24',
                            500: '#f59e0b',
                            600: '#d97706',
                        }
                    },
                    fontFamily: {
                        cairo: ['Cairo', 'sans-serif'],
                        tajawal: ['Tajawal', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
        }
        .mzad-gradient {
            background: linear-gradient(135deg, #8b1d30 0%, #5e0f1c 100%);
        }
        .mzad-card-hover {
            transition: all 0.25s ease-in-out;
        }
        .mzad-card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -10px rgba(139, 29, 48, 0.15);
        }
    </style>
    @if($isEn)
    {{-- تعديلات الاتجاه من اليسار إلى اليمين للواجهة الإنجليزية --}}
    <style>
        [dir="ltr"] i.ml-1, [dir="ltr"] span.ml-1 { margin-left: 0; margin-right: .25rem; }
        [dir="ltr"] .text-right { text-align: left; }
        [dir="ltr"] .fa-arrow-left, [dir="ltr"] .fa-arrow-right { transform: scaleX(-1); }
        [dir="ltr"] .border-r-4 { border-right-width: 0; border-left-width: 4px; }
        [dir="ltr"] #comments-section .pr-10 { padding-right: 0; padding-left: 2.5rem; }
        [dir="ltr"] #comments-section .mr-8 { margin-right: 0; margin-left: 2rem; }
        [dir="ltr"] .ltr-search-input { border-radius: .75rem 0 0 .75rem; padding-left: 2.5rem; padding-right: .75rem; }
        [dir="ltr"] .ltr-search-icon { right: auto; left: .75rem; }
        [dir="ltr"] .ltr-search-button { border-radius: 0 .75rem .75rem 0; }
        [dir="ltr"] .ltr-menu { left: auto; right: 0; }
    </style>
    @endif
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-slate-50 antialiased">

    <!-- Top Utility Bar -->
    <div class="bg-slate-900 text-slate-300 text-xs py-2 px-4 border-b border-slate-800">
        <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-2">
            <div class="flex items-center gap-3">
                <span><i class="fa-solid fa-clock ml-1 text-amber-400"></i> {{ __('سوق وسلع كافة المحافظات السورية') }}</span>
                <span class="hidden sm:inline-block">|</span>
                <!-- Mobile App Download Badges -->
                <div class="inline-flex items-center gap-2">
                    <a href="{{ route('download.android') }}" class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-500 text-white px-2.5 py-0.5 rounded-full text-[11px] font-bold shadow-sm transition">
                        <i class="fa-brands fa-android text-xs"></i>
                        <span>{{ __('تطبيق أندرويد (APK)') }}</span>
                    </a>
                    <span class="inline-flex items-center gap-1.5 bg-slate-800 text-slate-300 border border-slate-700 px-2.5 py-0.5 rounded-full text-[11px] font-medium">
                        <i class="fa-brands fa-apple text-xs text-slate-400"></i>
                        <span>{{ __('الآيفون') }}</span>
                        <span class="bg-amber-400/20 text-amber-300 text-[9px] px-1.5 py-0.2 rounded font-bold">{{ __('قريباً') }}</span>
                    </span>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('language.switch', $isEn ? 'ar' : 'en') }}" rel="nofollow" lang="{{ $isEn ? 'ar' : 'en' }}" class="font-bold text-amber-300 hover:text-amber-200 transition">
                    <i class="fa-solid fa-globe ml-1"></i>{{ $isEn ? 'العربية' : 'English' }}
                </a>
                <a href="{{ route('listings.index', ['condition' => 'new']) }}" class="hover:text-amber-400 transition">
                    <span class="bg-emerald-600 text-white px-2 py-0.5 rounded text-[10px] font-bold">{{ __('جديد') }}</span>
                </a>
                <a href="{{ route('listings.index', ['condition' => 'used']) }}" class="hover:text-amber-400 transition">
                    <span class="bg-blue-600 text-white px-2 py-0.5 rounded text-[10px] font-bold">{{ __('مستعمل') }}</span>
                </a>
                <a href="{{ route('wanted.index') }}" class="hover:text-amber-400 transition">
                    <span class="bg-amber-500 text-slate-950 px-2 py-0.5 rounded text-[10px] font-black ml-1">{{ __('مطلوب') }}</span> {{ __('طلبات الشراء') }}
                </a>
                <a href="{{ route('jobs.index') }}" class="hover:text-amber-400 transition hidden md:inline-block">
                    <i class="fa-solid fa-briefcase text-sky-400 ml-1"></i> {{ __('وظائف وعمل') }}
                </a>
                <a href="{{ route('services.index') }}" class="hover:text-amber-400 transition hidden md:inline-block">
                    <i class="fa-solid fa-screwdriver-wrench text-amber-400 ml-1"></i> {{ __('خدمات') }}
                </a>
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="text-amber-400 font-bold hover:underline">
                            <i class="fa-solid fa-gauge-high ml-1"></i> {{ __('لوحة الإدارة') }}
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </div>

    <!-- Main Navigation Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-40 shadow-sm">
        <div class="max-w-7xl mx-auto px-3 sm:px-4 py-3 flex items-center justify-between gap-2 sm:gap-4">
            
            <!-- Logo -->
            @php
                $siteLogo = \App\Models\SiteSetting::get('site_logo');
                $siteName = \App\Models\SiteSetting::get('site_name', __('صفقه Safqah'));
                $siteSlogan = \App\Models\SiteSetting::get('site_slogan', __('السوق السوري المفتوح لكافة السلع'));
            @endphp
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 flex-shrink-0 group">
                @if($siteLogo)
                    <img src="{{ Storage::disk('public')->url($siteLogo) }}" alt="{{ __($siteName) }}" class="h-11 max-w-[200px] object-contain group-hover:scale-105 transition">
                @else
                    <img src="{{ asset('images/safqahicon.png') }}" alt="{{ __($siteName) }}" class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl object-cover shadow-md group-hover:scale-105 transition border border-slate-200">
                    <div>
                        <span class="text-lg sm:text-2xl font-black tracking-tight text-slate-900 group-hover:text-brand-600 transition">{{ __($siteName) }}</span>
                        <span class="hidden sm:block text-[10px] text-slate-600 font-semibold leading-none">{{ __($siteSlogan) }}</span>
                    </div>
                @endif
            </a>

            <!-- Search Bar -->
            <div class="flex-1 max-w-2xl hidden md:block">
                <form action="{{ route('listings.index') }}" method="GET" class="flex items-center">
                    <div class="relative w-full flex">
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث عن سيارات، عقارات، هواتف، أثاث، مواصفات...') }}"
                               class="ltr-search-input w-full bg-slate-100 border border-slate-300 text-slate-900 text-sm rounded-r-xl pr-10 pl-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition">
                        <span class="ltr-search-icon absolute right-3 top-3 text-slate-600">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <select name="condition" class="bg-slate-200 border-y border-slate-300 text-xs font-semibold px-3 text-slate-700 focus:outline-none cursor-pointer">
                            <option value="">{{ __('كافة الحالات') }}</option>
                            <option value="new" {{ request('condition') == 'new' ? 'selected' : '' }}>{{ __('جديد فقط') }}</option>
                            <option value="used" {{ request('condition') == 'used' ? 'selected' : '' }}>{{ __('مستعمل فقط') }}</option>
                        </select>
                        <button type="submit" class="ltr-search-button bg-brand-500 hover:bg-brand-600 text-white text-sm font-bold px-5 py-2.5 rounded-l-xl transition flex items-center gap-1.5 flex-shrink-0">
                            <span>{{ __('بحث') }}</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Actions & User -->
            <div class="flex items-center gap-1.5 sm:gap-3">
                <!-- Post Ad CTA Button -->
                <a href="{{ route('listings.create') }}" aria-label="{{ __('أضف إعلانك مجاناً') }}" class="mzad-gradient text-white text-sm font-bold px-3 sm:px-4 py-2.5 rounded-xl shadow hover:shadow-lg transition flex items-center gap-2 group">
                    <div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center text-amber-400 group-hover:rotate-90 transition duration-300">
                        <i class="fa-solid fa-plus text-xs"></i>
                    </div>
                    <span class="hidden sm:inline">{{ __('أضف إعلانك مجاناً') }}</span>
                </a>

                @auth
                    <!-- Notifications -->
                    <a href="{{ route('notifications') }}" class="relative p-2.5 text-slate-600 hover:text-brand-500 hover:bg-slate-100 rounded-xl transition" title="{{ __('الإشعارات') }}">
                        <i class="fa-solid fa-bell text-lg"></i>
                        @php
                            $unreadCount = auth()->user()->inAppNotifications()->where('is_read', false)->count();
                        @endphp
                        @if($unreadCount > 0)
                            <span class="absolute top-1.5 right-1.5 w-4 h-4 bg-red-600 text-white rounded-full text-[10px] font-black flex items-center justify-center">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </a>

                    <!-- User Menu -->
                    <div class="relative group" x-data="{ open: false }">
                        <button class="flex items-center gap-2 p-1.5 rounded-xl hover:bg-slate-100 transition border border-slate-200">
                            <div class="w-8 h-8 rounded-full bg-brand-500 text-white flex items-center justify-center font-bold text-sm">
                                {{ mb_substr(auth()->user()->name, 0, 1) }}
                            </div>
                            <span class="text-xs font-bold text-slate-700 hidden lg:inline-block max-w-[100px] truncate">{{ auth()->user()->name }}</span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-600"></i>
                        </button>

                        <!-- Dropdown Menu -->
                        <div class="ltr-menu absolute left-0 mt-1 w-56 bg-white rounded-xl shadow-xl border border-slate-100 py-2 hidden group-hover:block hover:block z-50">
                            <div class="px-4 py-2 border-b border-slate-100">
                                <p class="text-xs text-slate-600">{{ __('تسجيل الدخول كـ') }}</p>
                                <p class="text-sm font-bold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                                <span class="inline-block mt-1 text-[10px] font-bold px-2 py-0.5 rounded {{ auth()->user()->role === 'seller' ? 'bg-amber-100 text-amber-800' : (auth()->user()->role === 'admin' ? 'bg-red-100 text-red-800' : 'bg-slate-100 text-slate-700') }}">
                                    {{ auth()->user()->role === 'seller' ? __('بائع معتمد') : (auth()->user()->role === 'admin' ? __('مدير النظام') : __('عضو')) }}
                                </span>
                            </div>
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-brand-600 hover:bg-brand-50">
                                <i class="fa-solid fa-gauge-high text-brand-500 w-4"></i> {{ __('لوحة تحكم حسابي') }}
                            </a>
                            <a href="{{ route('my-listings') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                <i class="fa-solid fa-boxes-stacked text-brand-500 w-4"></i> {{ __('إعلاناتي وسلعي') }}
                            </a>
                            <a href="{{ route('sellers.show', auth()->id()) }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                <i class="fa-solid fa-store text-blue-500 w-4"></i> {{ __('صفحتي ومتجري') }}
                            </a>
                            <a href="{{ route('notifications') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                <i class="fa-solid fa-bell text-amber-500 w-4"></i> {{ __('الإشعارات والمتابعات') }}
                            </a>
                            <a href="{{ route('saved-searches.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                <i class="fa-solid fa-magnifying-glass text-emerald-500 w-4"></i> {{ __('تنبيهات البحث') }}
                            </a>
                            <a href="{{ route('blocks.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                <i class="fa-solid fa-ban text-slate-400 w-4"></i> {{ __('المستخدمون المحظورون') }}
                            </a>
                            <a href="{{ route('support.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                <i class="fa-solid fa-headset text-emerald-600 w-4"></i> {{ __('تذاكر الدعم') }}
                            </a>
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-red-600 hover:bg-red-50 border-t border-slate-100">
                                    <i class="fa-solid fa-screwdriver-wrench w-4"></i> {{ __('لوحة تحكم الإدارة') }}
                                </a>
                            @endif
                            <form action="{{ route('logout') }}" method="POST" class="border-t border-slate-100 mt-1 pt-1">
                                @csrf
                                <button type="submit" class="w-full text-right flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-red-600 hover:bg-red-50">
                                    <i class="fa-solid fa-arrow-right-from-bracket w-4"></i> {{ __('تسجيل الخروج') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="flex items-center gap-2">
                        <a href="{{ route('login') }}" class="text-xs font-bold whitespace-nowrap text-slate-700 hover:text-brand-500 px-2 sm:px-3 py-2 rounded-lg hover:bg-slate-100 transition">
                            {{ __('دخول') }}
                        </a>
                        <a href="{{ route('register') }}" class="text-xs font-bold whitespace-nowrap bg-slate-100 text-slate-800 hover:bg-slate-200 px-2 sm:px-3 py-2 rounded-lg transition border border-slate-200">
                            {{ __('حساب جديد') }}
                        </a>
                    </div>
                @endauth
            </div>
        </div>

        <!-- Mobile Search Bar -->
        <div class="md:hidden px-4 pb-3">
            <form action="{{ route('listings.index') }}" method="GET" class="flex items-center">
                <div class="relative w-full flex">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث عن سيارات، عقارات، هواتف...') }}"
                           class="ltr-search-input w-full bg-slate-100 border border-slate-300 text-slate-900 text-xs rounded-r-xl pr-9 pl-2 py-2 focus:outline-none">
                    <span class="ltr-search-icon absolute right-3 top-2.5 text-slate-600 text-xs">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <button type="submit" class="ltr-search-button bg-brand-500 text-white text-xs font-bold px-4 py-2 rounded-l-xl">{{ __('بحث') }}</button>
                </div>
            </form>
        </div>
    </header>

    <!-- Global Alerts -->
    @if(session('success'))
        <div class="max-w-7xl mx-auto px-4 mt-4 w-full">
            <div class="bg-emerald-50 border-r-4 border-emerald-500 text-emerald-800 p-4 rounded-xl flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i>
                    <p class="text-sm font-bold">{{ __(session('success')) }}</p>
                </div>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="max-w-7xl mx-auto px-4 mt-4 w-full">
            <div class="bg-rose-50 border-r-4 border-rose-500 text-rose-800 p-4 rounded-xl flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-exclamation text-rose-600 text-lg"></i>
                    <p class="text-sm font-bold">{{ __(session('error')) }}</p>
                </div>
            </div>
        </div>
    @endif

    @if(session('info'))
        <div class="max-w-7xl mx-auto px-4 mt-4 w-full">
            <div class="bg-blue-50 border-r-4 border-blue-500 text-blue-800 p-4 rounded-xl flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-info text-blue-600 text-lg"></i>
                    <p class="text-sm font-bold">{{ __(session('info')) }}</p>
                </div>
            </div>
        </div>
    @endif

    <!-- Persistent VIP Featured Bar across all pages -->
    @php
        $globalVipListings = collect();
        try {
            $globalVipListings = \Illuminate\Support\Facades\Cache::remember('web_persistent_vip_v1', 120, function () {
                return \App\Models\Listing::with(['images', 'category'])
                    ->where('status', 'active')
                    ->where('is_featured', true)
                    ->latest()
                    ->take(10)
                    ->get();
            });
        } catch (\Throwable $e) {
            $globalVipListings = collect();
        }
    @endphp
    @if($globalVipListings->count() > 0)
        <section class="bg-gradient-to-l from-amber-50 via-white to-amber-50 border-b border-amber-200/80 py-2.5">
            <div class="max-w-7xl mx-auto px-4">
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-2 text-xs font-black text-slate-900">
                        <span class="bg-amber-400 text-slate-950 px-2 py-0.5 rounded-full text-[10px] font-black shadow-sm flex items-center gap-1">
                            <i class="fa-solid fa-crown text-[9px]"></i> VIP
                        </span>
                        <span>{{ __('الإعلانات المميزة') }}</span>
                    </div>
                    <a href="{{ route('featured.index') }}" class="text-[11px] font-bold text-brand-600 hover:underline">
                        {{ __('عرض الكل') }} <i class="fa-solid fa-arrow-left text-[10px] mr-0.5"></i>
                    </a>
                </div>
                <div class="flex gap-2.5 overflow-x-auto pb-1">
                    @foreach($globalVipListings as $vip)
                        @php
                            $vipImg = $vip->images->first();
                            $vipImgUrl = $vipImg ? $vipImg->url : 'https://images.unsplash.com/photo-1584438784894-089d6a62b8fa?auto=format&fit=crop&w=300&q=80';
                        @endphp
                        <a href="{{ route('listings.show', $vip->slug) }}" class="flex-shrink-0 w-56 bg-white rounded-xl border border-amber-300/80 hover:border-brand-500 p-2 flex items-center gap-2.5 shadow-sm transition">
                            <img src="{{ $vipImgUrl }}" alt="{{ $vip->title }}" class="w-12 h-12 rounded-lg object-cover flex-shrink-0 border border-slate-100">
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold text-slate-900 truncate">{{ $vip->title }}</p>
                                <p class="text-xs font-black text-brand-600 mt-0.5">{{ $vip->hasPrice() ? number_format($vip->price, 0) . ' ' . ($vip->currency === 'USD' ? '$' : __('ل.س')) : __($vip->listing_type_label) }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Content Block -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 mt-16 pt-12 pb-6 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 pb-10 border-b border-slate-800 text-sm">
                <!-- Col 1: About -->
                <div>
                    @php
                        $footerLogo = \App\Models\SiteSetting::get('site_logo');
                        $footerSiteName = \App\Models\SiteSetting::get('site_name', __('صفقه Safqah'));
                        $footerDesc = \App\Models\SiteSetting::get('footer_description', __('المنصة الأولى المفتوحة لعرض وبيع وشراء كافة البضائع والسلع الجديدة والمستعملة في جميع المحافظات والمناطق السورية، مع ميزة متابعة البائعين وتوثيق الإعلانات.'));
                        $fbUrl = \App\Models\SiteSetting::get('social_facebook', 'https://facebook.com');
                        $igUrl = \App\Models\SiteSetting::get('social_instagram', 'https://instagram.com');
                        $xUrl = \App\Models\SiteSetting::get('social_twitter', 'https://x.com');
                        $tgUrl = \App\Models\SiteSetting::get('social_telegram', 'https://t.me');
                        $waUrl = \App\Models\SiteSetting::get('social_whatsapp', 'https://wa.me/963944112233');
                    @endphp
                    <div class="flex items-center gap-2.5 mb-3">
                        @if($footerLogo)
                            <img src="{{ Storage::disk('public')->url($footerLogo) }}" alt="{{ __($footerSiteName) }}" class="h-8 max-w-[150px] object-contain">
                        @else
                            <img src="{{ asset('images/safqahicon.png') }}" alt="{{ __($footerSiteName) }}" class="w-9 h-9 rounded-lg object-cover border border-slate-700">
                            <span class="text-lg font-black text-white">{{ __($footerSiteName) }}</span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed mb-4">
                        {{ __($footerDesc) }}
                    </p>
                    <div class="flex items-center flex-wrap gap-2">
                        <span class="text-xs text-slate-400 ml-1">{{ __('تابعنا:') }}</span>
                        @if($fbUrl)
                            <a href="{{ $fbUrl }}" target="_blank" rel="noopener noreferrer" title="{{ __('فيسبوك') }}" class="w-7 h-7 rounded-full bg-slate-800 hover:bg-blue-600 text-white flex items-center justify-center transition text-xs"><i class="fa-brands fa-facebook-f"></i></a>
                        @endif
                        @if($igUrl)
                            <a href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer" title="{{ __('انستغرام') }}" class="w-7 h-7 rounded-full bg-slate-800 hover:bg-pink-600 text-white flex items-center justify-center transition text-xs"><i class="fa-brands fa-instagram"></i></a>
                        @endif
                        @if($xUrl)
                            <a href="{{ $xUrl }}" target="_blank" rel="noopener noreferrer" title="{{ __('منصة إكس') }}" class="w-7 h-7 rounded-full bg-slate-800 hover:bg-black text-white flex items-center justify-center transition text-xs"><i class="fa-brands fa-x-twitter"></i></a>
                        @endif
                        @if($tgUrl)
                            <a href="{{ $tgUrl }}" target="_blank" rel="noopener noreferrer" title="{{ __('تلغرام') }}" class="w-7 h-7 rounded-full bg-slate-800 hover:bg-sky-500 text-white flex items-center justify-center transition text-xs"><i class="fa-brands fa-telegram"></i></a>
                        @endif
                        @if($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" title="{{ __('واتساب') }}" class="w-7 h-7 rounded-full bg-slate-800 hover:bg-emerald-600 text-white flex items-center justify-center transition text-xs"><i class="fa-brands fa-whatsapp"></i></a>
                        @endif
                    </div>
                </div>

                <!-- Col 2: Categories -->
                <div>
                    <h4 class="text-white font-bold mb-3 text-sm flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-brand-500"></span> {{ __('الأقسام الرئيسية') }}
                    </h4>
                    <ul class="space-y-1.5 text-xs">
                        <li><a href="{{ route('listings.index', ['category' => 'cars-vehicles']) }}" class="hover:text-amber-400 transition">{{ __('سيارات ومركبات وقطع غيار') }}</a></li>
                        <li><a href="{{ route('listings.index', ['category' => 'real-estate']) }}" class="hover:text-amber-400 transition">{{ __('عقارات وشقق وأملاك') }}</a></li>
                        <li><a href="{{ route('listings.index', ['category' => 'electronics']) }}" class="hover:text-amber-400 transition">{{ __('إلكترونيات وموبايلات وطاقة') }}</a></li>
                        <li><a href="{{ route('listings.index', ['category' => 'furniture-decor']) }}" class="hover:text-amber-400 transition">{{ __('أثاث ومفروشات منزلية') }}</a></li>
                        <li><a href="{{ route('listings.index', ['category' => 'fashion-beauty']) }}" class="hover:text-amber-400 transition">{{ __('أزياء وموضة وساعات') }}</a></li>
                    </ul>
                </div>

                <!-- Col 3: Governorates -->
                <div>
                    <h4 class="text-white font-bold mb-3 text-sm flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span> {{ __('تغطية المحافظات') }}
                    </h4>
                    <div class="grid grid-cols-2 gap-1.5 text-xs">
                        <a href="{{ route('listings.index', ['governorate_id' => 1]) }}" class="hover:text-amber-400 transition">{{ __('دمشق العاصمة') }}</a>
                        <a href="{{ route('listings.index', ['governorate_id' => 2]) }}" class="hover:text-amber-400 transition">{{ __('ريف دمشق') }}</a>
                        <a href="{{ route('listings.index', ['governorate_id' => 3]) }}" class="hover:text-amber-400 transition">{{ __('حلب الشهباء') }}</a>
                        <a href="{{ route('listings.index', ['governorate_id' => 4]) }}" class="hover:text-amber-400 transition">{{ __('حمص العدية') }}</a>
                        <a href="{{ route('listings.index', ['governorate_id' => 5]) }}" class="hover:text-amber-400 transition">{{ __('اللاذقية عروس الساحل') }}</a>
                        <a href="{{ route('listings.index', ['governorate_id' => 6]) }}" class="hover:text-amber-400 transition">{{ __('طرطوس') }}</a>
                    </div>
                </div>

                <!-- Col 4: Safety & Condition -->
                <div>
                    <h4 class="text-white font-bold mb-3 text-sm flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span> {{ __('الأمان وسرعة البيع') }}
                    </h4>
                    <p class="text-xs text-slate-400 leading-relaxed mb-3">
                        {{ __('نظام صفقه Safqah يتيح لك تمييز السلع بين') }} <strong>{{ __('جديد') }}</strong> {{ __('و') }} <strong>{{ __('مستعمل') }}</strong>{{ __('، ومتابعة البائعين لتصلك إشعارات حية بالقطع الجديدة.') }}
                    </p>
                    <a href="{{ route('listings.create') }}" class="inline-flex items-center gap-2 bg-slate-800 hover:bg-slate-700 text-white text-xs px-3.5 py-2 rounded-lg border border-slate-700 transition">
                        <i class="fa-solid fa-camera text-brand-500"></i> {{ __('اعرض بضاعتك الآن مجاناً') }}
                    </a>
                </div>
            </div>

            <!-- Bottom Copyright -->
            @php
                $devName = \App\Models\SiteSetting::get('developer_name') ?: \App\Models\SiteSetting::defaultDeveloperName();
                $devUrl = \App\Models\SiteSetting::get('developer_url') ?: \App\Models\SiteSetting::defaultDeveloperUrl();
            @endphp
            <div class="pt-6 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-400 gap-2">
                <p>{{ \App\Models\SiteSetting::get('footer_copyright', '© ' . date('Y') . ' ' . __('منصة صفقه Safqah. جميع الحقوق محفوظة.')) }}</p>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('contact') }}" class="hover:text-amber-400 transition font-bold">{{ __('اتصل بنا والدعم') }}</a>
                    <span>•</span>
                    @foreach(\App\Support\InfoPages::PAGES as $infoKey => $infoPage)
                        <a href="{{ route('info.' . $infoKey) }}" class="hover:text-amber-400 transition">{{ \App\Support\InfoPages::localized($infoKey)['title'] }}</a>
                        <span>•</span>
                    @endforeach
                    <a href="{{ route('privacy') }}" class="hover:text-amber-400 transition font-bold">{{ __('سياسة الخصوصية وشروط الاستخدام') }}</a>
                    <span>•</span>
                    <a href="{{ route('sitemap') }}" class="hover:text-amber-400 transition">{{ __('خريطة الموقع (Sitemap XML)') }}</a>
                    <span>•</span>
                    <a href="{{ $devUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-amber-400 transition">
                        {{ __('المطور:') }} <strong class="text-white">{{ $devName }}</strong> ({{ str_replace(['https://', 'http://'], '', $devUrl) }})
                    </a>
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

