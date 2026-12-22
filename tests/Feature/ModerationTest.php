<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Governorate;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;
    private User $buyer;
    private User $admin;
    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->seller, $this->buyer, $this->admin] = [
            $this->user('seller@example.test'),
            $this->user('buyer@example.test'),
            $this->user('boss@example.test', 'admin'),
        ];
        $category = Category::create(['name_ar' => 'سيارات', 'name_en' => 'Cars', 'slug' => 'cars']);
        $governorate = Governorate::create(['name_ar' => 'دمشق', 'name_en' => 'Damascus', 'slug' => 'damascus']);
        $this->listing = Listing::create([
            'user_id' => $this->seller->id, 'category_id' => $category->id, 'governorate_id' => $governorate->id,
            'title' => 'سيارة للبيع', 'description' => 'وصف كامل للسيارة المعروضة', 'price' => 100,
            'currency' => 'USD', 'status' => 'active', 'allow_comments' => true,
        ]);
    }

    private function user(string $email, string $role = 'user'): User
    {
        return User::create(['name' => $email, 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_verified' => true]);
    }

    public function test_report_is_recorded_once_and_admin_can_remove_content(): void
    {
        $payload = ['listing_id' => $this->listing->id, 'reason' => 'fraud', 'details' => 'إعلان وهمي'];
        $this->postJson('/api/reports', $payload)->assertUnauthorized();
        $this->actingAs($this->buyer, 'sanctum')->postJson('/api/reports', $payload)->assertCreated();
        $this->postJson('/api/reports', $payload)->assertCreated();
        $this->assertSame(1, ContentReport::count());
        $this->actingAs($this->seller, 'sanctum')->postJson('/api/reports', $payload)->assertStatus(422);

        $report = ContentReport::first();
        $this->actingAs($this->buyer, 'web')->post("/admin/reports/{$report->id}/resolve", ['action' => 'remove']);
        $this->assertSame('open', $report->fresh()->status);

        $this->actingAs($this->admin, 'web')->get('/admin/reports')->assertOk()->assertSee('سيارة للبيع');
        $this->post("/admin/reports/{$report->id}/resolve", ['action' => 'remove'])->assertRedirect();
        $this->assertSame('rejected', Listing::find($this->listing->id)->status);
        $this->assertSame('resolved', $report->fresh()->status);
    }

    public function test_blocking_hides_content_only_from_the_blocker(): void
    {
        $comment = Comment::create(['listing_id' => $this->listing->id, 'user_id' => $this->buyer->id, 'comment' => 'تعليق المشتري', 'is_approved' => true]);

        $this->actingAs($this->seller, 'sanctum')->postJson("/api/users/{$this->admin->id}/block")->assertStatus(422);
        $this->postJson("/api/users/{$this->buyer->id}/block")->assertOk();
        $this->getJson("/api/listings/{$this->listing->id}")->assertOk()->assertJsonCount(0, 'data.comments');
        $this->actingAs($this->buyer, 'sanctum')->postJson("/api/listings/{$this->listing->id}/comments", ['comment' => 'مرة أخرى'])->assertForbidden();

        $this->postJson("/api/users/{$this->seller->id}/block")->assertOk();
        $this->getJson('/api/listings')->assertJsonCount(0, 'data');
        $this->getJson("/api/listings/{$this->listing->id}")->assertNotFound();
        $this->getJson('/api/blocks')->assertJsonPath('data.0.id', $this->seller->id);

        $this->postJson("/api/users/{$this->seller->id}/unblock")->assertOk();
        $this->getJson('/api/listings')->assertJsonCount(1, 'data');
        $this->assertNotNull($comment->id);
    }

    public function test_listing_page_shows_report_and_block_buttons(): void
    {
        $this->actingAs($this->buyer, 'web')->get('/listings/' . $this->listing->slug)
            ->assertOk()->assertSee('إبلاغ')->assertSee('حظر المعلن')->assertSee('</html>', false);
        $this->post("/users/{$this->seller->id}/block")->assertRedirect('/blocked-users');
        $this->get('/blocked-users')->assertOk()->assertSee($this->seller->name);
    }

    public function test_banned_user_is_locked_out_and_content_hidden(): void
    {
        $token = $this->seller->createToken('t')->plainTextToken;
        $this->actingAs($this->admin, 'web')->post("/admin/users/{$this->seller->id}/ban")->assertRedirect();
        $this->assertSame(0, $this->seller->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/listings')->assertJsonCount(0, 'data');
        $this->withToken($token)->getJson('/api/user')->assertStatus(401);
        $this->flushHeaders();
        $this->postJson('/api/login', ['email' => 'seller@example.test', 'password' => 'password123'])->assertForbidden();

        $this->actingAs($this->seller->fresh(), 'web')->get('/')->assertRedirect('/login');
    }
}
