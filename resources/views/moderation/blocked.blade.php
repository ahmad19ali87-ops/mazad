@extends('layouts.app')

@section('title', __('المستخدمون المحظورون | صفقه Safqah'))

@section('content')
<div class="max-w-xl mx-auto px-4 py-8">
    <h1 class="text-lg font-black text-slate-900 mb-4">{{ __('المستخدمون المحظورون') }}</h1>
    <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
        @forelse($users as $user)
            <div class="flex justify-between items-center p-4">
                <span class="text-sm font-bold text-slate-800">{{ $user->name }}</span>
                <form action="{{ route('blocks.destroy', $user->id) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs font-bold text-brand-500">{{ __('إلغاء الحظر') }}</button>
                </form>
            </div>
        @empty
            <p class="p-6 text-center text-sm text-slate-500">{{ __('لم تحظر أحداً.') }}</p>
        @endforelse
    </div>
</div>
@endsection
