<?php

namespace App\Http\Middleware;

use App\Models\BlockedIp;
use App\Services\SecurityMonitorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityFirewallMiddleware
{
    protected SecurityMonitorService $securityMonitor;

    public function __construct(SecurityMonitorService $securityMonitor)
    {
        $this->securityMonitor = $securityMonitor;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();

        // 1. Loopback addresses and admin routes are never blocked to avoid locking out the system administrator
        $isLocalhost = in_array($ip, ['127.0.0.1', '::1', 'localhost'], true);
        $isAdminRoute = $request->is('admin*') || $request->is('login');

        // Check if IP is currently blocked (except for admin rescue routes)
        if (!$isLocalhost && !$isAdminRoute && $this->securityMonitor->isIpBlocked($ip)) {
            $blocked = BlockedIp::where('ip_address', $ip)->first();
            $reason = $blocked ? $blocked->reason : 'حظر أمني بسبب مخالفة معايير الاستخدام';

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'error' => 'IP_BLOCKED',
                    'message' => 'تم حظر عنوان IP الخاص بك لدواعي الأمان والحماية.',
                    'details' => $reason,
                ], 403);
            }

            return response()->view('errors.blocked', [
                'ip' => $ip,
                'reason' => $reason,
                'blocked_until' => $blocked?->blocked_until?->format('Y-m-d H:i') ?? 'حظر دائم حتى إشعار آخر',
            ], 403);
        }

        // 2. Real-time attack inspection (SQLi, XSS, Scanner, Traversal)
        // Skip inspection on safe admin, login, Google OAuth callback, and asset routes
        if (!$isAdminRoute && !$request->is('build/*') && !$request->is('storage/*') && !$request->is('auth/google*') && !$request->is('support', 'support/*', 'api/support', 'api/support/*', 'reports', 'api/reports')) {
            $attack = $this->securityMonitor->inspectRequest($request);
            if ($attack) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'error' => 'ATTACK_PREVENTED',
                        'message' => 'تم رصد هجوم مشبوه وتم حظر اتصالك فورياً.',
                    ], 403);
                }

                return response()->view('errors.blocked', [
                    'ip' => $ip,
                    'reason' => 'تم رصد هجوم إلكتروني مشبوه وحظر الوصول حمايةً للنظام',
                    'blocked_until' => 'حظر أمني فوري',
                ], 403);
            }
        }

        $response = $next($request);

        // Security Hardening Headers across all web & API responses
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');

        return $response;
    }
}

