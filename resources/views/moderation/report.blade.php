{{-- زر إبلاغ يفتح نموذجاً صغيراً --}}
<details class="text-xs">
    <summary class="cursor-pointer text-slate-500 hover:text-red-600 font-bold list-none">
        <i class="fa-solid fa-flag"></i> {{ __('إبلاغ') }}
    </summary>
    <form action="{{ route('reports.store') }}" method="POST" class="mt-2 bg-white border border-slate-200 rounded-xl p-3 space-y-2">
        @csrf
        <input type="hidden" name="listing_id" value="{{ $listingId }}">
        @isset($commentId)
            <input type="hidden" name="comment_id" value="{{ $commentId }}">
        @endisset
        <select name="reason" required class="w-full border border-slate-200 rounded-lg p-2">
            @foreach(\App\Models\ContentReport::REASONS as $key => $label)
                <option value="{{ $key }}">{{ __($label) }}</option>
            @endforeach
        </select>
        <textarea name="details" rows="2" maxlength="1000" placeholder="{{ __('تفاصيل (اختياري)') }}" class="w-full border border-slate-200 rounded-lg p-2"></textarea>
        <button type="submit" class="bg-red-600 text-white font-bold px-4 py-2 rounded-lg">{{ __('إرسال البلاغ') }}</button>
    </form>
</details>
