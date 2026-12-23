<div class="space-y-4">
    @foreach($ticket->messages as $message)
        <div class="flex {{ $message->is_admin ? 'justify-end' : 'justify-start' }}">
            <div class="max-w-[85%] rounded-2xl p-4 border shadow-sm {{ $message->is_admin ? 'bg-brand-500 border-brand-600 text-white' : 'bg-white border-slate-200 text-slate-800' }}">
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold mb-1.5 {{ $message->is_admin ? 'text-amber-300' : 'text-brand-500' }}">
                    <i class="fa-solid {{ $message->is_admin ? 'fa-headset' : 'fa-user' }}"></i>
                    <span>{{ $message->is_admin ? __('إدارة صفقه') : ($ownerName ?? __('أنت')) }}</span>
                    <span class="font-normal opacity-70" dir="ltr">{{ $message->created_at->timezone('Asia/Damascus')->format('Y-m-d H:i') }}</span>
                </div>
                <p class="text-sm leading-relaxed whitespace-pre-line break-words">{{ $message->body }}</p>
            </div>
        </div>
    @endforeach
</div>
