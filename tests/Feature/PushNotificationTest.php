<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Models\InAppNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private string $keyFile;

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $this->keyFile = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($this->keyFile, json_encode([
            'project_id' => 'test-project',
            'client_email' => 'push@test-project.iam.gserviceaccount.com',
            'private_key' => $pem,
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));
        config(['services.fcm.credentials' => $this->keyFile]);

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'test-access']),
            'fcm.googleapis.com/*' => fn ($request) => str_starts_with($request['message']['token'], 'dead')
                ? Http::response([], 404)
                : Http::response(['name' => 'ok']),
        ]);
        $this->withoutDefer();
    }

    protected function tearDown(): void
    {
        @unlink($this->keyFile);
        parent::tearDown();
    }

    private function register(string $token, ?User $user = null): void
    {
        $this->app['auth']->forgetGuards();
        $headers = $user ? ['Authorization' => 'Bearer ' . $user->createToken('app')->plainTextToken] : [];
        $this->flushHeaders()
            ->postJson('/api/devices', ['token' => $token, 'platform' => 'android'], $headers)
            ->assertOk()
            ->assertJson(['push_enabled' => true]);
    }

    private function sentTokens(): array
    {
        return Http::recorded(fn ($r) => str_contains($r->url(), 'fcm.googleapis.com'))
            ->map(fn ($pair) => $pair[0]['message']['token'])
            ->sort()->values()->all();
    }

    private function notify(User $user): void
    {
        InAppNotification::create([
            'user_id' => $user->id,
            'title' => 'تعليق جديد',
            'message' => 'لديك تعليق',
            'type' => 'new_comment',
            'action_url' => '/listings/x',
        ]);
    }

    public function test_device_is_registered_once_and_follows_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $this->register('device-aaaaaaaaaaaaaaaaaaaa');
        $this->register('device-aaaaaaaaaaaaaaaaaaaa', $user);

        $this->assertSame(1, DeviceToken::count());
        $this->assertSame($user->id, DeviceToken::first()->user_id);
    }

    public function test_in_app_notification_is_pushed_only_to_its_owner(): void
    {
        $owner = User::factory()->create();
        $this->register('owner-aaaaaaaaaaaaaaaaaaaa', $owner);
        $this->register('other-aaaaaaaaaaaaaaaaaaaa', User::factory()->create());
        $this->register('guest-aaaaaaaaaaaaaaaaaaaa');

        $this->notify($owner);

        $this->assertSame(['owner-aaaaaaaaaaaaaaaaaaaa'], $this->sentTokens());
        Http::assertSent(fn ($r) => str_contains($r->url(), 'projects/test-project/messages:send')
            && $r['message']['notification']['title'] === 'تعليق جديد'
            && $r['message']['android']['notification']['channel_id'] === 'mazad_syria_alerts');
    }

    public function test_nothing_is_pushed_after_the_session_is_revoked(): void
    {
        $user = User::factory()->create();
        $this->register('owner-aaaaaaaaaaaaaaaaaaaa', $user);
        $user->tokens()->delete();

        $this->notify($user);

        $this->assertSame([], $this->sentTokens());
    }

    public function test_admin_broadcast_to_all_reaches_guests_and_dead_tokens_are_removed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->register('guest-aaaaaaaaaaaaaaaaaaaa');
        $this->register('dead-aaaaaaaaaaaaaaaaaaaaa');

        $this->app['auth']->forgetGuards();
        $this->flushHeaders()->actingAs($admin)->post(route('admin.broadcasts.store'), [
            'title' => 'إعلان عام',
            'message' => 'رسالة للجميع',
            'target_audience' => 'all',
            'send_app' => 1,
        ])->assertSessionHas('success');

        $this->assertContains('guest-aaaaaaaaaaaaaaaaaaaa', $this->sentTokens());
        $this->assertSame(1, DeviceToken::count());
    }

    public function test_without_credentials_nothing_is_sent_and_the_site_keeps_working(): void
    {
        config(['services.fcm.credentials' => '/nonexistent.json']);
        $user = User::factory()->create();
        $this->postJson('/api/devices', ['token' => 'guest-aaaaaaaaaaaaaaaaaaaa', 'platform' => 'android'])
            ->assertOk()->assertJson(['push_enabled' => false]);

        $this->notify($user);

        Http::assertNothingSent();
    }
}
