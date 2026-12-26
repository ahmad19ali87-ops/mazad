<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmed_email_alone_gives_no_badge(): void
    {
        $user = User::factory()->create(['is_verified' => true]);

        $this->assertFalse($user->fresh()->hasBadge());
        $this->getJson('/api/sellers/'.$user->id)->assertOk()->assertJsonPath('seller.is_verified', false);
    }

    public function test_admin_grants_and_revokes_without_touching_email_confirmation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['is_verified' => true]);

        $this->actingAs($admin)->post(route('admin.users.verify', $user->id))->assertRedirect();
        $this->assertTrue($user->fresh()->hasBadge());
        $this->getJson('/api/sellers/'.$user->id)->assertJsonPath('seller.is_verified', true);
        $this->assertDatabaseHas('in_app_notifications', ['user_id' => $user->id, 'title' => 'تم توثيق حسابك']);

        $this->actingAs($admin)->post(route('admin.users.verify', $user->id));
        $this->assertFalse($user->fresh()->hasBadge());
        $this->assertTrue($user->fresh()->is_verified);
    }

    public function test_user_can_request_it_through_a_support_ticket(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/support?category=verification')->assertOk()->assertSee('طلب توثيق الحساب');
        $this->actingAs($user)->post(route('support.store'), [
            'category' => 'verification', 'subject' => 'توثيق معرض سيارات', 'body' => 'معرض في دمشق، شارع بغداد',
        ])->assertRedirect();

        $ticket = \App\Models\SupportTicket::firstOrFail();
        $this->actingAs($admin)->get(route('admin.support.show', $ticket->id))->assertOk()->assertSee('منح التوثيق');
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
    }
}
