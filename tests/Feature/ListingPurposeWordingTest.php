<?php

namespace Tests\Feature;

use App\Models\{Category, Listing};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingPurposeWordingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function listing(string $type, string $category = 'electronics'): Listing
    {
        $listing = Listing::firstOrFail();
        $listing->update(['listing_type' => $type, 'category_id' => Category::where('slug', $category)->value('id'), 'condition' => 'new']);

        return $listing->fresh();
    }

    public function test_condition_and_closing_phrase_follow_the_purpose(): void
    {
        $expected = [
            'sale' => [true, 'تم البيع'], 'wanted' => [true, 'تم الشراء'], 'rent' => [false, 'تم التأجير'],
            'rent_wanted' => [false, 'تم الاستئجار'], 'job_offer' => [false, 'تم التوظيف'], 'job_seek' => [false, 'تم الحصول على عمل'],
        ];
        foreach ($expected as $type => [$hasCondition, $done]) {
            $listing = $this->listing($type);
            $this->assertSame($hasCondition, $listing->hasCondition(), $type);
            $this->assertSame($done, $listing->done_label, $type);
        }
    }

    public function test_changing_the_type_keeps_job_type_in_step(): void
    {
        $this->assertSame('vacancy', $this->listing('job_offer')->job_type);
        $this->assertNull($this->listing('sale')->job_type);
    }

    public function test_job_listing_has_no_condition_and_is_not_matched_by_the_filter(): void
    {
        $listing = $this->listing('sale', 'jobs-employment');
        $this->assertFalse($listing->hasCondition());
        $this->assertFalse(Listing::ofCondition('new')->whereKey($listing->id)->exists());
    }

    public function test_listings_page_counts_by_purpose(): void
    {
        $this->get('/listings')->assertOk()->assertSee('عدد الإعلانات')->assertDontSee('سلعة متاحة للبيع');
        $this->get('/listings?listing_type=job_offer&condition=new')->assertOk()
            ->assertSee('عدد فرص العمل')->assertDontSee('name="condition" value="new"', false);
    }

    public function test_every_listing_page_renders_for_each_purpose(): void
    {
        foreach (['sale', 'wanted', 'rent', 'rent_wanted', 'job_offer', 'job_seek'] as $type) {
            $listing = $this->listing($type);
            $this->actingAs($listing->user)->get(route('listings.show', $listing->slug))->assertOk();
            $this->actingAs($listing->user)->get(route('listings.edit', $listing->id))->assertOk();
            $this->actingAs($listing->user)->get(route('dashboard'))->assertOk();
        }
        $this->get(route('listings.create'))->assertOk();
        $this->get('/')->assertOk();
    }
}
