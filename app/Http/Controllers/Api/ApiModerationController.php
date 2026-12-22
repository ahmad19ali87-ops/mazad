<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ModerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiModerationController extends Controller
{
    public function __construct(private ModerationService $moderation)
    {
    }

    public function report(Request $request): JsonResponse
    {
        $this->moderation->report($request->user(), $request->validate(ModerationService::reportRules()));

        return response()->json(['success' => true, 'message' => 'وصلنا بلاغك وستراجعه الإدارة.'], 201);
    }

    public function blocked(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->moderation->blockedUsers($request->user())]);
    }

    public function block(Request $request, int $id): JsonResponse
    {
        $this->moderation->block($request->user(), $id);

        return response()->json(['success' => true, 'message' => 'تم حظر المستخدم.']);
    }

    public function unblock(Request $request, int $id): JsonResponse
    {
        $this->moderation->unblock($request->user(), $id);

        return response()->json(['success' => true, 'message' => 'تم إلغاء الحظر.']);
    }
}
