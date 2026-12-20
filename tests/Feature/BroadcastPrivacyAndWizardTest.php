<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\InAppNotification;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BroadcastPrivacyAndWizardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->artisan('migrate');
        $this->seed();
    }

    public function test_categories_api_includes_curated_image_urls(): void
    {
        $res = $this->getJson('/api/categories');
        $res->assertStatus(200)
            ->assertJson(['success' => true]);

        $categories = $res->json('data');
        $this->assertNotEmpty($categories);
        foreach ($categories as $cat) {
            $this->assertNotEmpty($cat['image_url']);
        }
    }

    public function test_privacy_policy_and_developer_info_exposed_on_web_and_api_and_editable_by_admin(): void
    {
        $this->get('/privacy-policy')
            ->assertStatus(200)
            ->assertSee('أحمد محسن العلي')
            ->assertSee('ahmadinsights.online');

        $apiRes = $this->getJson('/api/settings');
        $apiRes->assertStatus(200)
            ->assertJsonPath('data.developer_name', 'أحمد محسن العلي')
            ->assertJsonPath('data.developer_url', 'https://ahmadinsights.online');

        $this->assertNotEmpty($apiRes->json('data.privacy_policy_text'));

        // Admin edits privacy policy
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->post('/admin/appearance', [
            'privacy_policy_text' => 'سياسة خصوصية محدثة خصيصاً لمنصة صفقه Safqah.',
            'developer_name' => 'أحمد محسن العلي',
            'developer_url' => 'https://ahmadinsights.online',
        ])->assertRedirect();

        $this->getJson('/api/settings')
            ->assertStatus(200)
            ->assertJsonPath('data.privacy_policy_text', 'سياسة خصوصية محدثة خصيصاً لمنصة صفقه Safqah.');
    }

    public function test_admin_can_send_broadcast_notification_to_app_and_email(): void
    {
        Mail::fake();
        $admin = User::where('role', 'admin')->first();
        $buyer = User::where('email', 'ahmad.buyer@mazad.sy')->first();

        $res = $this->actingAs($admin)->post('/admin/broadcasts', [
            'title' => 'إشعار هام لجميع الأعضاء',
            'message' => 'تحديث جديد لتحسين سرعة واستقرار التطبيق.',
            'target_audience' => 'all',
            'send_app' => '1',
            'send_email' => '1',
        ]);

        $res->assertRedirect();

        $this->assertDatabaseHas('admin_broadcasts', [
            'title' => 'إشعار هام لجميع الأعضاء',
            'send_app' => 1,
            'send_email' => 1,
        ]);

        $this->assertTrue(
            InAppNotification::where('user_id', $buyer->id)
                ->where('title', 'إشعار هام لجميع الأعضاء')
                ->exists()
        );

        // Public feed returns broadcast even without auth
        $feedRes = $this->getJson('/api/notifications/feed');
        $feedRes->assertStatus(200)
            ->assertJsonFragment(['title' => 'إشعار هام لجميع الأعضاء']);
    }

    public function test_wizard_job_offer_and_disclaimer_validation(): void
    {
        $user = User::where('email', 'ahmad.buyer@mazad.sy')->first();
        $category = Category::where('slug', 'jobs-employment')->first() ?? Category::first();
        $gov = Governorate::first();

        // Missing terms_accepted on wizard submission fails
        $failRes = $this->actingAs($user)->post('/listings', [
            'wizard_submitted' => '1',
            'listing_type' => 'job_offer',
            'title' => 'مطلوب مطور لارافيل وفلاتر محترف',
            'category_id' => $category->id,
            'price' => 800,
            'currency' => 'USD',
            'governorate_id' => $gov->id,
            'description' => 'فرصة عمل مميزة بدوام كامل مع راتب مجزي وخبرة سنتين.',
        ]);
        $failRes->assertSessionHasErrors(['terms_accepted']);

        // With terms_accepted succeeds without requiring images for job_offer
        $okRes = $this->actingAs($user)->post('/listings', [
            'wizard_submitted' => '1',
            'terms_accepted' => '1',
            'listing_type' => 'job_offer',
            'title' => 'مطلوب مطور لارافيل وفلاتر محترف',
            'category_id' => $category->id,
            'price' => 800,
            'currency' => 'USD',
            'governorate_id' => $gov->id,
            'description' => 'فرصة عمل مميزة بدوام كامل مع راتب مجزي وخبرة سنتين.',
            'dynamic_specs' => [
                'نوع الدوام' => 'دوام كامل',
                'سنوات الخبرة المطلوبة' => 'سنتان',
            ],
        ]);
        $okRes->assertRedirect();

        $listing = Listing::where('title', 'مطلوب مطور لارافيل وفلاتر محترف')->first();
        $this->assertNotNull($listing);
        $this->assertEquals('job_offer', $listing->listing_type);
        $this->assertEquals('vacancy', $listing->job_type);
        $this->assertTrue((bool)$listing->terms_accepted);
        $this->assertEquals('دوام كامل', $listing->specs['نوع الدوام'] ?? null);
    }

    public function test_api_wizard_job_seek_and_terms_accepted(): void
    {
        $user = User::where('email', 'ahmad.buyer@mazad.sy')->first();
        $category = Category::first();
        $gov = Governorate::first();

        $failApi = $this->actingAs($user, 'sanctum')->postJson('/api/listings', [
            'wizard_submitted' => true,
            'listing_type' => 'job_seek',
            'title' => 'باحث عن عمل في مجال المحاسبة',
            'category_id' => $category->id,
            'price' => 450,
            'currency' => 'USD',
            'governorate_id' => $gov->id,
            'description' => 'محاسب خبرة 5 سنوات على البرامج المحاسبية وإعداد الميزانيات.',
        ]);
        $failApi->assertStatus(422)->assertJsonValidationErrors(['terms_accepted']);

        $okApi = $this->actingAs($user, 'sanctum')->postJson('/api/listings', [
            'wizard_submitted' => true,
            'terms_accepted' => true,
            'listing_type' => 'job_seek',
            'title' => 'باحث عن عمل في مجال المحاسبة',
            'category_id' => $category->id,
            'price' => 450,
            'currency' => 'USD',
            'governorate_id' => $gov->id,
            'description' => 'محاسب خبرة 5 سنوات على البرامج المحاسبية وإعداد الميزانيات.',
            'specs' => ['سنوات الخبرة' => '5 سنوات'],
        ]);
        $okApi->assertStatus(201)->assertJsonPath('data.listing_type', 'job_seek');
    }

    public function test_admin_can_pin_non_featured_listing_to_top_of_category(): void
    {
        $admin = User::where('role', 'admin')->first();
        $user = User::where('email', 'ahmad.buyer@mazad.sy')->first();
        $category = Category::first();
        $gov = Governorate::first();

        $olderPinned = Listing::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'governorate_id' => $gov->id,
            'title' => 'إعلان مثبت يدوياً غير مميز في أعلى القسم',
            'description' => 'وصف لإعلان مثبت في أعلى القسم بدون VIP.',
            'price' => 100,
            'currency' => 'USD',
            'condition' => 'used',
            'listing_type' => 'sale',
            'status' => 'active',
            'is_featured' => false,
            'is_pinned' => false,
            'created_at' => now()->subDays(5),
        ]);

        $newerRegular = Listing::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'governorate_id' => $gov->id,
            'title' => 'إعلان أحدث غير مثبت',
            'description' => 'وصف لإعلان جديد.',
            'price' => 200,
            'currency' => 'USD',
            'condition' => 'new',
            'listing_type' => 'sale',
            'status' => 'active',
            'is_featured' => true,
            'is_pinned' => false,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)->post("/admin/listings/{$olderPinned->id}/pinned")->assertRedirect();
        $olderPinned->refresh();
        $this->assertTrue((bool)$olderPinned->is_pinned);
        $this->assertFalse((bool)$olderPinned->is_featured);

        $apiRes = $this->getJson("/api/listings?category_id={$category->id}");
        $apiRes->assertStatus(200);
        $ids = collect($apiRes->json('data'))->pluck('id')->all();
        $this->assertSame($olderPinned->id, $ids[0]);
        $this->assertContains($newerRegular->id, $ids);
    }

    public function test_app_version_exposed_and_editable_and_seo_sitemap_valid(): void
    {
        $admin = User::where('role', 'admin')->first();
        $user = User::where('email', 'ahmad.buyer@mazad.sy')->first();
        $category = Category::first();
        $gov = Governorate::first();

        $activeListing = Listing::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'governorate_id' => $gov->id,
            'title' => 'سيارة فخمة في خريطة الموقع',
            'description' => 'وصف شامل للسيارة المعروضة.',
            'price' => 15000,
            'currency' => 'USD',
            'condition' => 'used',
            'listing_type' => 'sale',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post('/admin/appearance', [
            'mobile_app_version' => '2.4.0+12',
        ])->assertRedirect();

        $this->getJson('/api/settings')
            ->assertStatus(200)
            ->assertJsonPath('data.mobile_app_version', '2.4.0+12');

        $sitemapRes = $this->get('/sitemap.xml');
        $sitemapRes->assertStatus(200);
        $this->assertStringContainsString('xml', strtolower($sitemapRes->headers->get('Content-Type', '')));
        $sitemapRes->assertSee('<urlset', false);
        $sitemapRes->assertSee('/category/' . urlencode($category->slug), false);
        $sitemapRes->assertSee('/listings/' . urlencode($activeListing->slug), false);
    }

    public function test_seller_storefront_api_and_account_edit_delete(): void
    {
        $category = Category::first();
        $gov = Governorate::first();

        $seller = User::create([
            'name' => 'بائع متجر اختباري',
            'email' => 'seller.store.test@example.com',
            'phone' => '0991112233',
            'whatsapp' => '0991112233',
            'password' => bcrypt('password123'),
            'role' => 'user',
            'is_verified' => true,
        ]);

        $listing = Listing::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'governorate_id' => $gov->id,
            'title' => 'سلعة في متجر البائع',
            'description' => 'وصف سلعة داخل متجر البائع للتجربة.',
            'price' => 300,
            'currency' => 'USD',
            'condition' => 'new',
            'listing_type' => 'sale',
            'status' => 'active',
        ]);

        // Public Seller Storefront API
        $storeRes = $this->getJson("/api/sellers/{$seller->id}");
        $storeRes->assertStatus(200)
            ->assertJsonPath('seller.name', 'بائع متجر اختباري')
            ->assertJsonFragment(['id' => $listing->id]);

        // Update profile via API
        $updateRes = $this->actingAs($seller, 'sanctum')->putJson('/api/user/profile', [
            'name' => 'اسم جديد للمستخدم',
            'phone' => '0994445566',
            'whatsapp' => '0994445566',
            'governorate' => 'دمشق',
            'bio' => 'متجر إلكترونيات موثوق',
            'remember_contact_info' => true,
        ]);
        $updateRes->assertStatus(200)
            ->assertJsonPath('user.name', 'اسم جديد للمستخدم');

        // Delete account via API
        $deleteRes = $this->actingAs($seller, 'sanctum')->deleteJson('/api/user');
        $deleteRes->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseMissing('users', ['id' => $seller->id]);
    }
}
