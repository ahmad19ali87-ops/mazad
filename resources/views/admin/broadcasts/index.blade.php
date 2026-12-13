@extends('layouts.admin')

@section('title', 'إرسال الإشعارات الجماعية للتطبيق والبريد | إدارة صفقه Safqah')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-slate-900 border border-slate-800 p-5 rounded-2xl">
        <div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-500/10 text-sky-400 border border-sky-500/20 text-xs font-bold mb-1">
                <i class="fa-solid fa-paper-plane"></i>
                <span>إدارة تنبيهات تطبيق الأندرويد والبريد الإلكتروني</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-white">إرسال إشعارات للمستخدمين (التطبيق + البريد)</h1>
            <p class="text-xs text-slate-400 mt-1">تصل الإشعارات فوراً إلى هواتف المستخدمين حتى خارج التطبيق، مع خيار إرسال نسخة رسمية من البريد info@ahmadinsights.online</p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs">
            <div class="bg-slate-800 px-3 py-2 rounded-xl border border-slate-700">
                <span class="block text-slate-400 text-[10px]">كل المستخدمين</span>
                <span class="font-black text-white text-sm">{{ $audienceCounts['all'] }}</span>
            </div>
            <div class="bg-slate-800 px-3 py-2 rounded-xl border border-slate-700">
                <span class="block text-slate-400 text-[10px]">البائعون</span>
                <span class="font-black text-amber-400 text-sm">{{ $audienceCounts['sellers'] }}</span>
            </div>
            <div class="bg-slate-800 px-3 py-2 rounded-xl border border-slate-700">
                <span class="block text-slate-400 text-[10px]">المشترون</span>
                <span class="font-black text-sky-400 text-sm">{{ $audienceCounts['buyers'] }}</span>
            </div>
            <div class="bg-slate-800 px-3 py-2 rounded-xl border border-slate-700">
                <span class="block text-slate-400 text-[10px]">الموثقون</span>
                <span class="font-black text-emerald-400 text-sm">{{ $audienceCounts['verified'] }}</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Compose Form -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 h-fit">
            <h3 class="text-sm font-bold text-white mb-4 pb-2 border-b border-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-bullhorn text-amber-400"></i>
                <span>إنشاء إشعار جديد</span>
            </h3>

            @if ($errors->any())
                <div class="bg-rose-900/50 border border-rose-500 p-3 rounded-xl mb-4 text-xs text-rose-200">
                    @foreach ($errors->all() as $error)
                        <div>• {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('admin.broadcasts.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf

                <div>
                    <label class="block font-bold text-slate-400 mb-1">عنوان الإشعار <span class="text-rose-400">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" placeholder="مثال: تحديث جديد في صفقه Safqah أو عروض مميزة"
                           class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2.5 text-white focus:outline-none focus:ring-2 focus:ring-brand-500" required>
                </div>

                <div>
                    <label class="block font-bold text-slate-400 mb-1">نص الرسالة والتفاصيل <span class="text-rose-400">*</span></label>
                    <textarea name="message" rows="4" placeholder="اكتب نص الإشعار الذي سيظهر في شريط إشعارات الهاتف وفي البريد الإلكتروني..."
                              class="w-full bg-slate-800 border border-slate-700 rounded-xl p-3 text-white focus:outline-none focus:ring-2 focus:ring-brand-500" required>{{ old('message') }}</textarea>
                </div>

                <div>
                    <label class="block font-bold text-slate-400 mb-1">الفئة المستهدفة</label>
                    <select name="target_audience" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2.5 text-white cursor-pointer">
                        <option value="all">جميع المستخدمين ({{ $audienceCounts['all'] }})</option>
                        <option value="sellers">البائعون وأصحاب المتاجر فقط ({{ $audienceCounts['sellers'] }})</option>
                        <option value="buyers">المشترون والمستخدمون ({{ $audienceCounts['buyers'] }})</option>
                        <option value="verified">الحسابات الموثقة فقط ({{ $audienceCounts['verified'] }})</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-400 mb-1">رابط توجيهي عند الضغط (اختياري)</label>
                    <input type="text" name="action_url" value="{{ old('action_url', '/') }}" placeholder="/ أو رابط سلعة"
                           class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2.5 text-white font-mono focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>

                <!-- Channels -->
                <div class="space-y-2.5 pt-2 border-t border-slate-800">
                    <label class="flex items-center justify-between p-3 bg-slate-800/70 rounded-xl border border-slate-700 cursor-pointer">
                        <div>
                            <span class="font-bold text-white block">إشعار فوري عبر تطبيق الهاتف</span>
                            <span class="text-[10px] text-slate-400">يصل إلى شريط إشعارات الأندرويد حتى خارج التطبيق</span>
                        </div>
                        <input type="hidden" name="send_app" value="0">
                        <input type="checkbox" name="send_app" value="1" checked class="w-5 h-5 rounded text-brand-500">
                    </label>

                    <label class="flex items-center justify-between p-3 bg-slate-800/70 rounded-xl border border-slate-700 cursor-pointer">
                        <div>
                            <span class="font-bold text-white block">إرسال نسخة عبر البريد الإلكتروني</span>
                            <span class="text-[10px] text-slate-400">يرسل من البريد الرسمي info@ahmadinsights.online</span>
                        </div>
                        <input type="hidden" name="send_email" value="0">
                        <input type="checkbox" name="send_email" value="1" class="w-5 h-5 rounded text-sky-500">
                    </label>
                </div>

                <button type="submit" class="w-full bg-brand-500 hover:bg-brand-600 text-white font-bold py-3 rounded-xl transition shadow-lg flex items-center justify-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>إرسال الإشعار الآن</span>
                </button>
            </form>
        </div>

        <!-- History -->
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
                <h3 class="text-sm font-bold text-white mb-4 pb-2 border-b border-slate-800">سجل الإشعارات المرسلة</h3>

                @forelse($broadcasts as $item)
                    <div class="bg-slate-800/70 border border-slate-700/70 rounded-xl p-4 mb-3">
                        <div class="flex justify-between items-start gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="text-sm font-black text-white">{{ $item->title }}</span>
                                    @if($item->send_app)
                                        <span class="text-[10px] bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-2 py-0.5 rounded-full font-bold">
                                            <i class="fa-solid fa-mobile-screen ml-1"></i>التطبيق
                                        </span>
                                    @endif
                                    @if($item->send_email)
                                        <span class="text-[10px] bg-sky-500/20 text-sky-300 border border-sky-500/30 px-2 py-0.5 rounded-full font-bold">
                                            <i class="fa-solid fa-envelope ml-1"></i>البريد ({{ $item->emails_sent }})
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-300 leading-relaxed">{{ $item->message }}</p>
                                <div class="flex flex-wrap items-center gap-3 mt-2 text-[10px] text-slate-400">
                                    <span><i class="fa-solid fa-users ml-1"></i> المستهدفون: {{ $item->recipients_count }} مستخدم</span>
                                    <span><i class="fa-regular fa-clock ml-1"></i> {{ $item->created_at->diffForHumans() }}</span>
                                </div>
                            </div>

                            <form action="{{ route('admin.broadcasts.destroy', $item->id) }}" method="POST" onsubmit="return confirm('حذف هذا السجل؟');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-400 hover:text-rose-300 text-xs p-1.5 rounded-lg hover:bg-slate-700">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-10 text-slate-400 text-xs">
                        <i class="fa-regular fa-bell-slash text-3xl mb-2 block text-slate-600"></i>
                        لم يتم إرسال أي إشعارات جماعية بعد.
                    </div>
                @endforelse

                <div class="mt-4">
                    {{ $broadcasts->links() }}
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
