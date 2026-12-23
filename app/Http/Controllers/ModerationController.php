<?php

namespace App\Http\Controllers;

use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModerationController extends Controller
{
    public function __construct(private ModerationService $moderation)
    {
    }

    public function report(Request $request): RedirectResponse
    {
        $this->moderation->report($request->user(), $request->validate(ModerationService::reportRules()));

        return back()->with('success', __('وصلنا بلاغك وستراجعه الإدارة. شكراً لك.'));
    }

    public function blocked(Request $request): View
    {
        return view('moderation.blocked', ['users' => $this->moderation->blockedUsers($request->user())]);
    }

    public function block(Request $request, int $id): RedirectResponse
    {
        $this->moderation->block($request->user(), $id);

        return redirect()->route('blocks.index')->with('success', __('تم الحظر، ولن يظهر لك محتوى هذا المستخدم.'));
    }

    public function unblock(Request $request, int $id): RedirectResponse
    {
        $this->moderation->unblock($request->user(), $id);

        return back()->with('success', __('تم إلغاء الحظر.'));
    }
}
