<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RejectBannedUsers
{
    private const MESSAGE = 'تم إيقاف حسابك لمخالفة شروط الاستخدام.';

    public function handle(Request $request, Closure $next)
    {
        if ($request->is('api/*')) {
            if ($request->bearerToken() && auth('sanctum')->user()?->banned_at) {
                return response()->json(['success' => false, 'message' => self::MESSAGE], 403);
            }
        } elseif (Auth::guard('web')->user()?->banned_at) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', self::MESSAGE);
        }

        return $next($request);
    }
}
