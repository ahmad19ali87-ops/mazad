<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Follow;
use App\Models\Governorate;
use App\Models\Listing;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteConstraintsTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;
    private Category $category;
    private Subcategory $sub;
    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seller = User::factory()->create();
        $this->category = Category::create(['name_ar' => 'قسم', 'name_en' => 'Cat', 'slug' => 'cat']);
        $this->sub = Subcategory::create(['category_id' => $this->category->id, 'name_ar' => 'فرعي', 'name_en' => 'Sub', 'slug' => 'sub']);
        $governorate = Governorate::create(['name_ar' => 'دمشق', 'name_en' => 'Damascus', 'slug' => 'damascus']);
        $this->listing = Listing::create([
            'user_id' => $this->seller->id, 'category_id' => $this->category->id, 'subcategory_id' => $this->sub->id,
            'governorate_id' => $governorate->id, 'title' => 'إعلان', 'slug' => 'ad', 'description' => 'وصف الإعلان',
            'price' => 1, 'status' => 'active',
        ]);

        $buyer = User::factory()->create();
        $buyer->savedListings()->attach($this->listing->id);
        Follow::create(['follower_id' => $buyer->id, 'seller_id' => $this->seller->id]);
        Comment::create(['listing_id' => $this->listing->id, 'user_id' => $this->seller->id, 'comment' => 'تعليق']);
    }

    public function test_saved_listing_can_be_deleted_permanently(): void
    {
        $this->listing->forceDelete();

        $this->assertDatabaseCount('saved_listings', 0);
    }

    public function test_user_with_saved_ads_followers_and_comments_can_be_deleted(): void
    {
        $this->seller->delete();

        $this->assertDatabaseCount('listings', 0);
        $this->assertDatabaseCount('follows', 0);
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_deleting_a_used_subcategory_keeps_the_listing(): void
    {
        $this->sub->delete();

        $this->assertNull($this->listing->fresh()->subcategory_id);
    }

    public function test_category_with_listings_is_not_deleted_from_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $this->category->id))->assertSessionHas('error');

        $this->assertNotNull($this->category->fresh());
    }
}
