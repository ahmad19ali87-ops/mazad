<?php

namespace Tests\Feature;

use App\Models\{Listing, ListingImage};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RemoveListingImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    private function listingWithTwoImages(): array
    {
        $listing = Listing::firstOrFail();
        $listing->images()->delete();
        $images = [];
        foreach ([1, 2] as $n) {
            Storage::disk('public')->put("listings/{$listing->id}/$n.jpg", 'x');
            $images[] = ListingImage::create(['listing_id' => $listing->id, 'image_path' => "listings/{$listing->id}/$n.jpg", 'is_primary' => $n === 1, 'sort_order' => $n]);
        }

        return [$listing, $images];
    }

    private function form(Listing $listing, array $extra): array
    {
        return $extra + [
            'title' => 'إعلان للتجربة', 'category_id' => $listing->category_id, 'price' => 100, 'currency' => 'USD',
            'description' => 'وصف تجريبي طويل بما يكفي', 'governorate_id' => $listing->governorate_id,
        ];
    }

    public function test_edit_page_offers_removing_each_photo(): void
    {
        [$listing, $images] = $this->listingWithTwoImages();

        $this->actingAs($listing->user)->get(route('listings.edit', $listing->id))->assertOk()
            ->assertSee('name="delete_image_ids[]" value="' . $images[0]->id . '"', false);
    }

    public function test_website_removes_the_chosen_photo_and_promotes_the_next_one(): void
    {
        [$listing, [$first, $second]] = $this->listingWithTwoImages();

        $this->actingAs($listing->user)
            ->put(route('listings.update', $listing->id), $this->form($listing, ['delete_image_ids' => [$first->id]]))
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertNull(ListingImage::find($first->id));
        Storage::disk('public')->assertMissing($first->image_path);
        Storage::disk('public')->assertExists($second->image_path);
        $this->assertTrue($second->fresh()->is_primary);
    }

    public function test_app_api_removes_the_chosen_photo(): void
    {
        [$listing, [$first]] = $this->listingWithTwoImages();
        Sanctum::actingAs($listing->user);

        $this->putJson("/api/listings/{$listing->id}", $this->form($listing, ['delete_image_ids' => [$first->id]]))->assertOk();

        $this->assertSame(1, $listing->images()->count());
        Storage::disk('public')->assertMissing($first->image_path);
    }

    public function test_photos_of_another_listing_cannot_be_removed(): void
    {
        [$listing, [$first]] = $this->listingWithTwoImages();
        $other = Listing::whereKeyNot($listing->id)->firstOrFail();

        $this->actingAs($other->user)
            ->put(route('listings.update', $other->id), $this->form($other, ['delete_image_ids' => [$first->id]]))
            ->assertRedirect();

        $this->assertNotNull(ListingImage::find($first->id));
        Storage::disk('public')->assertExists($first->image_path);
    }
}
