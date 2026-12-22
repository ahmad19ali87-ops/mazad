<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AccountTakeoverTest extends TestCase
{
    use RefreshDatabase;

    private function victim(array $extra = []): User
    {
        return User::create(array_merge([
            'name' => 'Victim Admin', 'email' => 'admin@example.test', 'phone' => '0999000111',
            'password' => 'secret-password', 'role' => 'admin', 'is_verified' => true,
        ], $extra));
    }

    public function test_api_verify_email_does_not_issue_token_without_code(): void
    {
        $this->victim();
        $res = $this->postJson('/api/verify-email', ['email' => 'admin@example.test', 'code' => '000000']);
        $this->assertNull($res->json('token'));
    }

    public function test_web_verify_email_does_not_log_in_without_code(): void
    {
        $this->victim();
        $this->post('/verify-email', ['email' => 'admin@example.test', 'code' => '000000']);
        $this->assertGuest();
    }

    public function test_google_access_token_from_another_app_is_rejected(): void
    {
        $this->victim();
        config(['services.google.client_id' => 'safqah-client']);
        Http::fake([
            '*/userinfo' => Http::response(['sub' => '1', 'email' => 'admin@example.test', 'email_verified' => true]),
            '*tokeninfo*' => Http::response(['aud' => 'some-other-app', 'azp' => 'some-other-app']),
        ]);
        $res = $this->postJson('/api/auth/google', ['access_token' => 'foreign']);
        $this->assertNull($res->json('token'));
    }

    public function test_public_listings_do_not_leak_seller_email(): void
    {
        $this->seed();
        $body = $this->getJson('/api/listings')->assertOk()->getContent();
        $this->assertStringNotContainsString('"email"', $body);
    }

    public function test_web_reset_code_guessing_is_throttled(): void
    {
        $this->victim(['password_reset_code' => '123456', 'password_reset_expires_at' => now()->addMinutes(10)]);
        $last = null;
        for ($i = 0; $i < 30; $i++) {
            $last = $this->post('/reset-password', [
                'email' => 'admin@example.test', 'code' => '999999',
                'password' => 'newpass123', 'password_confirmation' => 'newpass123',
            ]);
        }
        $this->assertSame(429, $last->getStatusCode());
    }
}
