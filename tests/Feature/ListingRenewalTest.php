<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\InAppNotification;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingRenewalTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
    }

    private function listing(array $attributes = []): Listing
    {
        $category = Category::firstOrCreate(['slug' => 'cars'], ['name_ar' => 'سيارات', 'name_en' => 'Cars']);
        $governorate = Governorate::firstOrCreate(['slug' => 'aleppo'], ['name_ar' => 'حلب', 'name_en' => 'Aleppo']);

        return Listing::create($attributes + [
            'user_id' => $this->owner->id,
            'category_id' => $category->id,
            'governorate_id' => $governorate->id,
            'title' => 'سيارة للتجديد',
            'description' => 'بحالة ممتازة جداً',
            'price' => 100,
            'listing_type' => 'sale',
            'status' => 'active',
        ]);
    }

    private function run_job(): void
    {
        $this->artisan('listings:renewal')->assertSuccessful();
    }

    private function headers(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer ' . $user->createToken('app')->plainTextToken];
    }

    public function test_reminds_after_30_days_then_hides_a_week_later(): void
    {
        $listing = $this->listing();

        $this->travel(29)->days();
        $this->run_job();
        $this->assertSame(0, InAppNotification::where('type', 'listing_renewal')->count());

        $this->travel(2)->days();
        $this->run_job();
        $this->run_job();
        $this->assertSame(1, InAppNotification::where('type', 'listing_renewal')->count());
        $this->assertSame('active', $listing->fresh()->status);

        $this->travel(8)->days();
        $this->run_job();
        $this->assertSame('expired', $listing->fresh()->status);
        $this->getJson('/api/listings')->assertJsonCount(0, 'data');
    }

    public function test_owner_renews_an_expired_listing_and_others_cannot(): void
    {
        $listing = $this->listing(['status' => 'expired']);

        $this->postJson("/api/listings/{$listing->id}/renew", [], $this->headers(User::factory()->create()))->assertForbidden();
        $this->postJson("/api/listings/{$listing->id}/renew", [], $this->headers($this->owner))->assertOk();

        $this->assertSame('active', $listing->fresh()->status);
        $this->assertNotNull($listing->fresh()->confirmed_at);
    }

    public function test_admin_hidden_listing_cannot_be_renewed(): void
    {
        $listing = $this->listing(['status' => 'hidden']);

        $this->postJson("/api/listings/{$listing->id}/renew", [], $this->headers($this->owner))->assertForbidden();
    }

    public function test_dashboard_offers_renewal_and_sold_listings_do_not_expire(): void
    {
        $this->listing(['status' => 'expired']);
        $sold = $this->listing(['status' => 'sold', 'is_sold' => true]);

        $this->actingAs($this->owner)->get('/my-listings')->assertOk()->assertSee('ما زال متاحاً');

        $this->travel(60)->days();
        $this->run_job();
        $this->assertSame('sold', $sold->fresh()->status);
    }
}
