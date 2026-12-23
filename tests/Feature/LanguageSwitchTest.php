<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_is_arabic_by_default_and_can_switch_to_english(): void
    {
        $this->get('/')->assertOk()->assertSee('lang="ar" dir="rtl"', false)->assertSee('تصفح حسب الأقسام');

        $this->get('/lang/en')->assertRedirect()->assertSessionHas('locale', 'en');

        $this->get('/')->assertOk()
            ->assertSee('lang="en" dir="ltr"', false)
            ->assertSee('Browse by category')
            ->assertDontSee('تصفح حسب الأقسام');

        $this->get('/lang/ar');
        $this->get('/')->assertSee('تصفح حسب الأقسام');
    }

    public function test_listing_and_auth_pages_render_in_english(): void
    {
        $this->seed();
        $listing = \App\Models\Listing::where('status', 'active')->firstOrFail();
        $english = $this->withSession(['locale' => 'en']);

        $english->get('/listings')->assertOk()->assertSee('Apply filters');
        $english->get("/listings/{$listing->slug}")->assertOk()->assertSee('Comments and questions');
        $english->get('/login')->assertOk()->assertSee('Remember me on this device');
        $english->get('/register')->assertOk()->assertSee('Account type');
        $english->get('/forgot-password')->assertOk()->assertSee('Send code and link');
        $english->post('/login', [])->assertSessionHasErrors(['email' => 'Please enter your email']);

        $this->actingAs(\App\Models\User::factory()->create(['email_verified_at' => now()]))
            ->withSession(['locale' => 'en'])
            ->get("/listings/{$listing->slug}")->assertOk()->assertSee('Block advertiser')->assertSee('Send report');
    }

    public function test_unknown_language_is_rejected(): void
    {
        $this->get('/lang/fr')->assertNotFound();
    }

    public function test_account_support_and_static_pages_render_in_english(): void
    {
        $this->seed();
        $listing = \App\Models\Listing::where('status', 'active')->firstOrFail();
        $english = $this->actingAs($listing->user)->withSession(['locale' => 'en']);

        $english->get('/listings/create')->assertOk()->assertSee('Post a new ad');
        $english->get("/listings/{$listing->id}/edit")->assertOk()->assertSee('Save changes');
        $english->get('/dashboard')->assertOk()->assertSee('Delete my account permanently');
        $english->get('/my-listings')->assertOk()->assertSee('My listings');
        $english->get('/notifications')->assertOk()->assertSee('Notifications and alerts');
        $english->get("/sellers/{$listing->user_id}")->assertOk()->assertSee('Member since');
        $english->get('/support')->assertOk()->assertSee('Send ticket');
        $english->get('/contact')->assertOk()->assertSee('Support email');
        $english->get('/privacy-policy')->assertOk()
            ->assertSee('Terms of use and disclaimer')
            ->assertDontSee(mb_substr(\App\Models\SiteSetting::defaultPrivacyPolicy(), 0, 30))
            ->assertDontSee(mb_substr(\App\Models\SiteSetting::defaultTermsOfUse(), 0, 30));
    }

    public function test_not_found_page_follows_the_language_cookie(): void
    {
        $this->withUnencryptedCookie('locale', 'en')->get('/no-such-page')
            ->assertNotFound()->assertSee('Sorry, this page or item')->assertSee('dir="ltr"', false);
    }

    public function test_api_messages_stay_arabic(): void
    {
        $this->withUnencryptedCookie('locale', 'en')->getJson('/api/v1/categories');

        $this->assertSame('ar', app()->getLocale());
    }
}
