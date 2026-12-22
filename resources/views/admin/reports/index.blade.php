@extends('layouts.admin')

@section('title', 'البلاغات | إدارة صفقه Safqah')

@section('content')
<h1 class="text-xl font-black text-white mb-4">البلاغات</h1>

<div class="space-y-3">
    @forelse($reports as $report)
        <div class="bg-slate-800/80 rounded-2xl border border-slate-700 p-4 text-xs text-slate-300 space-y-2">
            <div class="flex justify-between">
                <span class="font-bold text-white">{{ \App\Models\ContentReport::REASONS[$report->reason] ?? $report->reason }}</span>
                <span class="text-slate-400">{{ ['open' => 'مفتوح', 'resolved' => 'حُذف المحتوى', 'dismissed' => 'مرفوض'][$report->status] ?? $report->status }} • {{ $report->created_at->diffForHumans() }}</span>
            </div>
            <div>المُبلِّغ: {{ $report->reporter?->name }} — صاحب المحتوى: {{ $report->reportedUser?->name }}
                @if($report->reportedUser?->banned_at) <span class="text-red-400">(موقوف)</span> @endif
            </div>
            @if($report->listing)
                <div>الإعلان: <a class="text-sky-400" href="{{ route('listings.show', $report->listing->slug) }}" target="_blank">{{ $report->listing->title }}</a></div>
            @endif
            @if($report->comment)
                <div class="bg-slate-900 rounded-lg p-2">التعليق: {{ $report->comment->comment }}</div>
            @endif
            @if($report->details)
                <div class="text-slate-400">{{ $report->details }}</div>
            @endif

            @if($report->status === 'open')
                <div class="flex flex-wrap gap-2 pt-1">
                    <form action="{{ route('admin.reports.resolve', $report->id) }}" method="POST" onsubmit="return confirm('حذف المحتوى المبلغ عنه؟');">
                        @csrf
                        <input type="hidden" name="action" value="remove">
                        <button class="bg-red-600 text-white font-bold px-3 py-1.5 rounded-lg">حذف المحتوى</button>
                    </form>
                    <form action="{{ route('admin.reports.resolve', $report->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="action" value="dismiss">
                        <button class="bg-slate-700 text-white font-bold px-3 py-1.5 rounded-lg">تجاهل البلاغ</button>
                    </form>
                    @if($report->reportedUser && !$report->reportedUser->isAdmin())
                        <form action="{{ route('admin.users.ban', $report->reported_user_id) }}" method="POST" onsubmit="return confirm('تغيير حالة إيقاف هذا المستخدم؟');">
                            @csrf
                            <button class="bg-amber-500 text-slate-950 font-bold px-3 py-1.5 rounded-lg">{{ $report->reportedUser->banned_at ? 'إلغاء الإيقاف' : 'إيقاف المستخدم' }}</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    @empty
        <p class="text-center text-slate-400 py-10">لا توجد بلاغات.</p>
    @endforelse
</div>
<div class="mt-4">{{ $reports->links() }}</div>
@endsection
