<?php

namespace Tests\Feature;

use App\Models\BlockedIp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityFirewallTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        Route::middleware('web')->get(
            '/security-test/health',
            fn () => response()->json([
                'success' => true,
                'controller_reached' => true,
            ])
        );

        Route::middleware('web')->get(
            '/security-test/client-ip',
            fn (Request $request) => response()->json([
                'client_ip' => $request->ip(),
            ])
        );
    }

    public function test_normal_request_passes_firewall(): void
    {
        $response = $this
            ->withServerVariables([
                'REMOTE_ADDR' => '198.51.100.10',
            ])
            ->get('/security-test/health');

        $response->assertOk();

        $response->assertJson([
            'success' => true,
            'controller_reached' => true,
        ]);
    }

    public function test_blocked_ip_cannot_access_application(): void
    {
        BlockedIp::create([
            'ip_address' => '198.51.100.20',
            'reason' => 'Security test',
            'blocked_until' => now()->addHours(24),
            'is_permanent' => false,
            'blocked_by' => 'Automated Test',
            'attempts_count' => 1,
        ]);

        $response = $this
            ->withServerVariables([
                'REMOTE_ADDR' => '198.51.100.20',
            ])
            ->get('/security-test/health');

        $response->assertStatus(403);
    }

    public function test_detected_xss_request_is_rejected(): void
    {
        $response = $this
            ->withServerVariables([
                'REMOTE_ADDR' => '198.51.100.30',
            ])
            ->get('/security-test/health?input=javascript:alert(1)');

        $response->assertStatus(403);

        $this->assertDatabaseHas('security_logs', [
            'ip_address' => '198.51.100.30',
            'event_type' => 'xss_attempt',
        ]);
    }

    public function test_detected_sql_injection_request_is_rejected(): void
    {
        $response = $this
            ->withServerVariables([
                'REMOTE_ADDR' => '198.51.100.40',
            ])
            ->get('/security-test/health?input=UNION%20SELECT');

        $response->assertStatus(403);

        $this->assertDatabaseHas('security_logs', [
            'ip_address' => '198.51.100.40',
            'event_type' => 'sql_injection',
        ]);
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/security-test/health');

        $response->assertHeader(
            'X-Content-Type-Options',
            'nosniff'
        );

        $response->assertHeader(
            'X-Frame-Options',
            'SAMEORIGIN'
        );
    }

    public function test_legitimate_content_is_not_blocked(): void
    {
        $normalInputs = [
            'سيارة للبيع بحالة ممتازة',
            'لدي كتاب لتعليم SQL و JavaScript',
            'السعر 1500000 ليرة سورية',
            'هل المنتج متوفر؟ شكراً لك!',
            'https://example.com/product/123',
            'هاتف جديد مع ضمان لمدة سنة',
        ];

        foreach ($normalInputs as $index => $text) {
            $response = $this
                ->withServerVariables([
                    'REMOTE_ADDR' => '198.51.100.' . (100 + $index),
                ])
                ->get('/security-test/health?' . http_build_query([
                    'description' => $text,
                ]));

            $response->assertOk();
        }
    }

    public function test_expired_ip_block_is_not_enforced(): void
    {
        $ip = '198.51.100.60';

        BlockedIp::create([
            'ip_address' => $ip,
            'reason' => 'Expired security test',
            'blocked_until' => now()->subMinute(),
            'is_permanent' => false,
            'blocked_by' => 'Automated Test',
            'attempts_count' => 1,
        ]);

        Cache::put("ip_blocked_{$ip}", true, 3600);

        $response = $this
            ->withServerVariables([
                'REMOTE_ADDR' => $ip,
            ])
            ->get('/security-test/health');

        $response->assertOk();

        $this->assertDatabaseMissing('blocked_ips', [
            'ip_address' => $ip,
        ]);
    }

    public function test_request_ip_is_not_spoofed_by_untrusted_headers(): void
    {
        $response = $this
            ->withServerVariables([
                'REMOTE_ADDR' => '198.51.100.10',
                'HTTP_X_FORWARDED_FOR' => '203.0.113.99',
            ])
            ->get('/security-test/client-ip');

        $response->assertOk();

        $response->assertJsonPath(
            'client_ip',
            '198.51.100.10'
        );
    }
}