<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\InAppNotification;
use App\Models\Listing;
use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedSearchTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Governorate $governorate;
    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->category = Category::create(['name_ar' => 'سيارات', 'name_en' => 'Cars', 'slug' => 'cars']);
        $this->governorate = Governorate::create(['name_ar' => 'حلب', 'name_en' => 'Aleppo', 'slug' => 'aleppo']);
        $this->seller = User::factory()->create();
    }

    private function listing(array $attributes = []): Listing
    {
        return Listing::create($attributes + [
            'user_id' => $this->seller->id,
            'category_id' => $this->category->id,
            'governorate_id' => $this->governorate->id,
            'title' => 'سيارة كيا ريو',
            'description' => 'بحالة ممتازة',
            'price' => 100,
            'listing_type' => 'sale',
            'status' => 'active',
        ]);
    }

    private function alerts(User $user): int
    {
        return InAppNotification::where('user_id', $user->id)->where('type', 'saved_search')->count();
    }

    public function test_matching_users_are_alerted_once_when_a_listing_appears(): void
    {
        $match = User::factory()->create();
        $other = User::factory()->create();
        SavedSearch::create(['user_id' => $match->id, 'q' => 'سياره', 'governorate_id' => $this->governorate->id]);
        SavedSearch::create(['user_id' => $match->id, 'category_id' => $this->category->id]);
        SavedSearch::create(['user_id' => $other->id, 'q' => 'دراجة']);
        SavedSearch::create(['user_id' => $this->seller->id, 'category_id' => $this->category->id]);

        $listing = $this->listing(['status' => 'pending']);
        $this->assertSame(0, $this->alerts($match));

        $listing->update(['status' => 'active']);
        $listing->update(['status' => 'pending']);
        $listing->update(['status' => 'active']);

        $this->assertSame(1, $this->alerts($match));
        $this->assertSame(0, $this->alerts($other));
        $this->assertSame(0, $this->alerts($this->seller));
    }

    public function test_user_saves_lists_and_deletes_only_own_searches(): void
    {
        $user = User::factory()->create();
        $headers = ['Authorization' => 'Bearer ' . $user->createToken('app')->plainTextToken];

        $this->postJson('/api/saved-searches', [], $headers)->assertStatus(422);
        $this->postJson('/api/saved-searches', ['q' => 'كيا'], $headers)->assertCreated();
        $this->postJson('/api/saved-searches', ['q' => 'كيا'], $headers)->assertCreated();
        $this->getJson('/api/saved-searches', $headers)->assertOk()->assertJsonCount(1, 'data');

        $foreign = SavedSearch::create(['user_id' => $this->seller->id, 'q' => 'x']);
        $this->postJson("/api/saved-searches/{$foreign->id}/delete", [], $headers)->assertNotFound();
    }

    public function test_website_shows_the_alert_button_and_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/listings?category=cars')->assertOk()->assertSee('نبّهني بالإعلانات الجديدة');
        $this->actingAs($user)->post('/saved-searches', ['category_id' => $this->category->id])->assertSessionHas('success');
        $this->actingAs($user)->get('/saved-searches')->assertOk()->assertSee('سيارات');
    }

    public function test_cached_app_listings_refresh_after_a_change(): void
    {
        $this->listing();
        $this->getJson('/api/listings')->assertJsonCount(1, 'data');
        $this->getJson('/api/listings')->assertJsonCount(1, 'data');

        $second = $this->listing(['title' => 'سيارة ثانية']);
        $this->getJson('/api/listings')->assertJsonCount(2, 'data');

        $second->delete();
        $this->getJson('/api/listings')->assertJsonCount(1, 'data');
    }
}
