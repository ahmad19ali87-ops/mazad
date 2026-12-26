<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'لوحة تحكم إدارة صفقه Safqah')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/safqahicon.png') }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Alpine.js Core -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            500: '#8b1d30',
                            600: '#751424',
                            700: '#5e0f1c',
                            800: '#480a14',
                        }
                    },
                    fontFamily: {
                        cairo: ['Cairo', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>body { font-family: 'Cairo', sans-serif; background: #0f172a; color: #f8fafc; }</style>
</head>
<body class="min-h-screen flex flex-col antialiased">

    <!-- Top Admin Header -->
    <header class="bg-slate-900 border-b border-slate-800 px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/safqahicon.png') }}" alt="صفقه Safqah" class="w-9 h-9 rounded-xl object-cover shadow border border-slate-700">
                <div>
                    <span class="text-lg font-black tracking-tight text-white">إدارة <span class="text-amber-400">صفقه Safqah</span></span>
                    <span class="block text-[10px] text-slate-400 leading-none">Control Panel & Moderation</span>
                </div>
            </a>

            <!-- Nav Links -->
            <nav class="hidden md:flex items-center gap-1 text-xs font-bold mr-6">
                <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.dashboard') ? 'bg-brand-500 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    الرئيسية
                </a>
                <a href="{{ route('admin.categories.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.categories.*') ? 'bg-brand-500 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    الأقسام والفروع
                </a>
                <a href="{{ route('admin.listings.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.listings.*') ? 'bg-brand-500 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    إدارة السلع
                </a>
                <a href="{{ route('admin.users.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.users.*') ? 'bg-brand-500 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    المستخدمين والبائعين
                </a>
                <a href="{{ route('admin.comments.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.comments.*') ? 'bg-brand-500 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    التعليقات
                </a>
                <a href="{{ route('admin.banners.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.banners.*') ? 'bg-brand-500 text-white' : 'text-amber-400 hover:bg-slate-800' }} flex items-center gap-1.5">
                    <i class="fa-solid fa-rectangle-ad"></i>
                    <span>البنرات والسلايدر</span>
                </a>
                @php $openTickets = \App\Models\SupportTicket::where('status', 'open')->count(); @endphp
                <a href="{{ route('admin.support.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.support.*') ? 'bg-brand-500 text-white' : 'text-emerald-400 hover:bg-slate-800' }} flex items-center gap-1.5">
                    <i class="fa-solid fa-headset"></i>
                    <span>تذاكر الدعم</span>
                    @if($openTickets)
                        <span class="bg-red-600 text-white rounded-full px-1.5 text-[10px]">{{ $openTickets }}</span>
                    @endif
                </a>
                @php $openReports = \App\Models\ContentReport::where('status', 'open')->count(); @endphp
                <a href="{{ route('admin.reports.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.reports.*') ? 'bg-brand-500 text-white' : 'text-amber-400 hover:bg-slate-800' }} flex items-center gap-1.5">
                    <i class="fa-solid fa-flag"></i>
                    <span>البلاغات</span>
                    @if($openReports)
                        <span class="bg-red-600 text-white rounded-full px-1.5 text-[10px]">{{ $openReports }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.broadcasts.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.broadcasts.*') ? 'bg-brand-500 text-white' : 'text-sky-400 hover:bg-slate-800' }} flex items-center gap-1.5">
                    <i class="fa-solid fa-bell"></i>
                    <span>إشعارات التطبيق والبريد</span>
                </a>
                <a href="{{ route('admin.security.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.security.*') ? 'bg-rose-700 text-white' : 'text-rose-400 hover:bg-slate-800' }} flex items-center gap-1.5">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>درع الأمان والهجمات</span>
                </a>
                <a href="{{ route('admin.pages.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.pages.*') ? 'bg-brand-500 text-white' : 'text-sky-400 hover:bg-slate-800' }} flex items-center gap-1.5">
                    <i class="fa-solid fa-file-lines"></i>
                    <span>الصفحات التعريفية</span>
                </a>
                <a href="{{ route('admin.appearance.index') }}" class="px-3 py-1.5 rounded-lg {{ request()->routeIs('admin.appearance.*') ? 'bg-brand-500 text-white' : 'text-amber-400 hover:bg-slate-800' }} flex items-center gap-1.5">
                    <i class="fa-solid fa-palette"></i>
                    <span>المظهر والواجهة</span>
                </a>
            </nav>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('home') }}" target="_blank" class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-300 px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 border border-slate-700">
                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                <span>عرض الموقع</span>
            </a>
            <span class="text-xs text-slate-400 font-bold hidden sm:inline">{{ auth()->user()->name }}</span>
        </div>
    </header>

    <!-- Global Alerts in Admin -->
    @if(session('success'))
        <div class="max-w-7xl mx-auto px-6 mt-4 w-full">
            <div class="bg-emerald-900/60 border border-emerald-500 text-emerald-200 p-3 rounded-xl text-xs font-bold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="max-w-7xl mx-auto px-6 mt-4 w-full">
            <div class="bg-rose-900/60 border border-rose-500 text-rose-200 p-3 rounded-xl text-xs font-bold flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

    <main class="flex-1 max-w-7xl mx-auto px-6 py-8 w-full">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>

