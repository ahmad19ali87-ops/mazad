<?php

namespace Tests\Feature;

use App\Models\{BlockedIp, Listing, ListingImage, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingSafetyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->owner = User::factory()->create(['email_verified_at' => now(), 'is_verified' => true, 'role' => 'user']);
        $this->listing = Listing::firstOrFail();
        $this->listing->update(['user_id' => $this->owner->id]);
    }

    private function setStatus(string $status): void
    {
        $this->listing->refresh();
        $this->listing->forceFill(['status' => $status, 'is_sold' => false])->save();
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'title' => 'عنوان صالح للإعلان', 'category_id' => $this->listing->category_id, 'price' => 5,
            'currency' => 'USD', 'description' => 'وصف تفصيلي صالح للإعلان', 'governorate_id' => $this->listing->governorate_id,
        ];
    }

    public function test_owner_cannot_publish_a_listing_under_moderation(): void
    {
        foreach (['pending', 'rejected', 'hidden'] as $status) {
            $this->setStatus($status);
            $this->actingAs($this->owner)->post("/listings/{$this->listing->id}/sold");
            $this->actingAs($this->owner)->put("/listings/{$this->listing->id}", $this->payload(['status' => 'active']));
            $this->assertSame($status, $this->listing->fresh()->status);

            $this->actingAs($this->owner, 'sanctum')->postJson("/api/listings/{$this->listing->id}/sold")->assertForbidden();
            $this->actingAs($this->owner, 'sanctum')->putJson("/api/listings/{$this->listing->id}", $this->payload(['status' => 'active']))->assertOk();
            $this->assertSame($status, $this->listing->fresh()->status);
        }
    }

    public function test_owner_can_still_pause_resume_and_mark_sold(): void
    {
        $this->setStatus('active');
        $url = "/listings/{$this->listing->id}";

        $this->actingAs($this->owner)->put($url, $this->payload(['status' => 'pending']));
        $this->assertSame('pending', $this->listing->fresh()->status);

        $this->actingAs($this->owner)->put($url, $this->payload(['status' => 'active']));
        $this->assertSame('active', $this->listing->fresh()->status);

        $this->actingAs($this->owner)->post("{$url}/sold");
        $this->assertSame('sold', $this->listing->fresh()->status);
    }

    public function test_hidden_listing_is_readable_only_by_owner(): void
    {
        $this->setStatus('pending');
        $url = "/api/listings/{$this->listing->id}";

        $this->getJson($url)->assertNotFound();
        $this->actingAs(User::factory()->create(), 'sanctum')->getJson($url)->assertNotFound();
        $this->actingAs($this->owner, 'sanctum')->getJson($url)->assertOk();
    }

    public function test_editing_keeps_comments_disabled(): void
    {
        $this->setStatus('active');
        $this->listing->update(['allow_comments' => false]);

        $this->actingAs($this->owner)->put("/listings/{$this->listing->id}", $this->payload(['status' => 'active']));
        $this->actingAs($this->owner, 'sanctum')->putJson("/api/listings/{$this->listing->id}", $this->payload());

        $this->assertFalse($this->listing->fresh()->allow_comments);
    }

    private function fakeImage(): string
    {
        Storage::fake('public');
        $path = "listings/{$this->listing->id}/photo.jpg";
        Storage::disk('public')->put($path, 'x');
        ListingImage::create(['listing_id' => $this->listing->id, 'image_path' => $path]);

        return $path;
    }

    public function test_owner_delete_removes_image_files(): void
    {
        $path = $this->fakeImage();
        $this->actingAs($this->owner)->delete("/listings/{$this->listing->id}");
        Storage::disk('public')->assertMissing($path);
    }

    public function test_account_deletion_removes_image_files(): void
    {
        $path = $this->fakeImage();
        $this->listing->delete(); // حتى الإعلان المحذوف سابقاً
        $this->actingAs($this->owner, 'sanctum')->deleteJson('/api/user')->assertOk();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_free_text_does_not_get_users_blocked(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);

        foreach (['Skills: JavaScript: React', 'We will insert into the team', 'union select onclick= ../', '<script>x</script>'] as $text) {
            $this->actingAs($this->owner)->post('/listings', ['description' => $text, 'title' => $text])->assertStatus(302);
            $this->get('/listings?q=' . urlencode($text))->assertOk();
        }

        $this->assertSame(0, BlockedIp::count());
    }

    public function test_probes_are_still_rejected(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.8'])->get('/.env')->assertForbidden();
    }
}
