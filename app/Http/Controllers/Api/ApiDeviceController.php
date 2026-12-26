<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Services\PushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiDeviceController extends Controller
{
    // يسجّل الهاتف لاستقبال الإشعارات، مسجلاً دخوله كان أو زائراً
    public function store(Request $request, PushService $push): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string|min:20|max:4096',
            'platform' => 'required|in:android,ios',
        ]);

        $user = $request->user('sanctum');

        DeviceToken::updateOrCreate(
            ['token_hash' => hash('sha256', $validated['token'])],
            [
                'token' => $validated['token'],
                'platform' => $validated['platform'],
                'user_id' => $user?->id,
                'access_token_id' => $user?->currentAccessToken()?->id,
            ],
        );

        return response()->json(['success' => true, 'push_enabled' => $push->isConfigured()]);
    }
}
