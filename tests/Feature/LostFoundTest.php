<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Listing;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LostFoundTest extends TestCase
{
    use RefreshDatabase;

    private function migration()
    {
        return require database_path('migrations/2026_12_26_000004_add_lost_and_found_category.php');
    }

    private function data(Category $category, array $extra = []): array
    {
        $governorate = Governorate::firstOrCreate(['name_ar' => 'دمشق'], ['name_en' => 'Damascus', 'slug' => 'damascus']);

        return $extra + [
            'title' => 'محفظة سوداء صغيرة', 'category_id' => $category->id, 'governorate_id' => $governorate->id,
            'description' => 'وصف كافٍ لغرض ضائع قرب الساحة العامة', 'terms_accepted' => 1,
        ];
    }

    public function test_migration_adopts_the_category_the_admin_created(): void
    {
        $own = Category::create(['name_ar' => 'مفقودات', 'is_active' => true]);
        $this->migration()->up();
        $this->migration()->up();

        $this->assertSame('lost-found', $own->fresh()->slug);
        $this->assertSame(1, Category::count());
        $this->assertSame(5, Subcategory::where('category_id', $own->id)->count());
    }

    public function test_lost_and_found_need_no_price_and_stay_in_their_category(): void
    {
        $other = Category::create(['name_ar' => 'سيارات', 'slug' => 'cars-vehicles', 'is_active' => true]);
        $this->migration()->up();
        $lost = Category::where('slug', 'lost-found')->firstOrFail();
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/listings', $this->data($lost, ['listing_type' => 'lost', 'price' => 500]))
            ->assertCreated();
        $listing = Listing::firstOrFail();
        $this->assertEquals(0, $listing->price);
        $this->assertSame('مفقود', $listing->listing_type_label);
        $this->assertSame('تم العثور عليه', $listing->done_label);
        $this->assertFalse($listing->hasCondition());

        $this->actingAs($user, 'sanctum')->postJson('/api/listings', $this->data($other, ['listing_type' => 'found']))
            ->assertStatus(422)->assertJsonValidationErrors('listing_type');
        $this->actingAs($user, 'sanctum')->postJson('/api/listings', $this->data($lost, ['listing_type' => 'sale', 'price' => 5]))
            ->assertStatus(422)->assertJsonValidationErrors('listing_type');

        $this->actingAs($user)->post(route('listings.store'), $this->data($lost, ['listing_type' => 'found']))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(2, Listing::count());

        $this->actingAs($user)->put(route('listings.update', $listing->id), $this->data($lost, ['listing_type' => 'lost']))
            ->assertSessionHasNoErrors();

        $this->get('/listings/' . $listing->slug)->assertOk()->assertSee('مفقود');
        $this->get('/listings?listing_type=lost')->assertOk()->assertSee('محفظة سوداء');
        foreach (['/', '/listings/create', "/listings/{$listing->id}/edit", '/dashboard', '/my-listings'] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }
}
