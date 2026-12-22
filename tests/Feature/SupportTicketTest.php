<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email, string $role = 'user'): User
    {
        return User::create([
            'name' => 'مستخدم ' . $role, 'email' => $email, 'phone' => (string) random_int(900000000, 999999999),
            'password' => 'secret-password', 'role' => $role, 'is_verified' => true,
        ]);
    }

    public function test_contact_page_is_public_and_tickets_require_login(): void
    {
        $this->get('/contact')->assertOk()->assertSee('info@ahmadinsights.online')->assertSee('ahmad19ali87@gmail.com');
        $this->get('/support')->assertRedirect('/login');
    }

    public function test_full_ticket_cycle(): void
    {
        $owner = $this->user('owner@example.test');
        $admin = $this->user('boss@example.test', 'admin');

        $this->actingAs($owner)->post('/support', [
            'subject' => 'مشكلة في إعلاني', 'category' => 'listing',
            'body' => 'لا أستطيع delete from قائمة إعلاناتي',
        ])->assertSessionHasNoErrors();
        $ticket = SupportTicket::firstOrFail();
        $this->assertSame('open', $ticket->status);
        $this->assertDatabaseHas('in_app_notifications', ['user_id' => $admin->id, 'type' => 'support_ticket']);
        $this->get("/support/{$ticket->id}")->assertOk()->assertSee('مشكلة في إعلاني');

        $this->actingAs($admin)->get('/admin/support')->assertOk()->assertSee('مشكلة في إعلاني');
        $this->post("/admin/support/{$ticket->id}/reply", ['body' => 'تم الحل'])->assertSessionHasNoErrors();
        $this->assertSame('answered', $ticket->fresh()->status);
        $this->assertDatabaseHas('in_app_notifications', ['user_id' => $owner->id, 'type' => 'support_ticket']);
        $this->get("/admin/support/{$ticket->id}")->assertOk()->assertSee('تم الحل');

        $this->post("/admin/support/{$ticket->id}/status", ['status' => 'closed']);
        $this->assertTrue($ticket->fresh()->isClosed());

        $this->actingAs($owner)->post("/support/{$ticket->id}/reply", ['body' => 'رد بعد الإغلاق']);
        $this->assertDatabaseMissing('support_messages', ['body' => 'رد بعد الإغلاق']);
    }

    public function test_users_cannot_see_or_touch_other_tickets(): void
    {
        $owner = $this->user('a@example.test');
        $other = $this->user('b@example.test');
        $ticket = SupportTicket::create(['user_id' => $owner->id, 'subject' => 'خاص بي', 'last_reply_at' => now()]);

        $this->actingAs($other)->get("/support/{$ticket->id}")->assertNotFound();
        $this->post("/support/{$ticket->id}/reply", ['body' => 'دخيل'])->assertNotFound();
        $this->post("/support/{$ticket->id}/close")->assertNotFound();
        $this->get('/admin/support')->assertForbidden();
    }

    public function test_message_html_is_escaped(): void
    {
        $owner = $this->user('c@example.test');
        $this->actingAs($owner)->post('/support', [
            'subject' => 'اختبار النص', 'category' => 'other', 'body' => '<script>alert(1)</script> نص',
        ]);
        $this->get('/support/' . SupportTicket::firstOrFail()->id)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_api_ticket_cycle_and_isolation(): void
    {
        $owner = $this->user('api@example.test');
        $other = $this->user('api2@example.test');
        $this->getJson('/api/support')->assertUnauthorized();

        $id = $this->actingAs($owner, 'sanctum')->postJson('/api/support', [
            'subject' => 'من التطبيق', 'category' => 'account', 'body' => 'تفاصيل select from الطلب',
        ])->assertCreated()->json('data.id');

        $this->getJson('/api/support')->assertOk()->assertJsonPath('data.0.status', 'open');
        $this->postJson("/api/support/{$id}/reply", ['body' => 'رد إضافي'])->assertOk()->assertJsonCount(2, 'data.messages');

        $this->actingAs($other, 'sanctum')->getJson("/api/support/{$id}")->assertNotFound();
        $this->postJson("/api/support/{$id}/reply", ['body' => 'دخيل'])->assertNotFound();
        $this->postJson("/api/support/{$id}/close")->assertNotFound();

        $this->actingAs($owner, 'sanctum')->postJson("/api/support/{$id}/close")->assertJsonPath('data.status', 'closed');
        $this->postJson("/api/support/{$id}/reply", ['body' => 'بعد الإغلاق'])->assertStatus(422);
    }
}
