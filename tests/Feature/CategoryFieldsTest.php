<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\InAppNotification;
use App\Models\Listing;
use App\Models\Subcategory;
use App\Models\User;
use App\Models\AdminBroadcast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryFieldsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function food(array $extra = []): Category
    {
        return Category::create($extra + [
            'name_ar' => 'مواد غذائية', 'is_active' => true, 'has_condition' => false,
            'fields' => [['key' => 'الوزن', 'type' => 'text', 'hint' => 'مثال: 5 كغ', 'options' => [], 'required' => true]],
        ]);
    }

    private function payload(Category $category, array $extra = []): array
    {
        $governorate = Governorate::firstOrCreate(['slug' => 'damascus'], ['name_ar' => 'دمشق', 'is_active' => true]);

        return $extra + [
            'title' => 'زيت زيتون بلدي', 'category_id' => $category->id, 'listing_type' => 'sale',
            'price' => 100, 'currency' => 'SYP', 'description' => 'زيت زيتون من إنتاج هذا الموسم',
            'governorate_id' => $governorate->id,
        ];
    }

    public function test_admin_edits_category_fields_options_and_condition(): void
    {
        $category = $this->food(['has_condition' => true, 'fields' => []]);

        $this->actingAs($this->admin())->get(route('admin.categories.edit', $category->id))->assertOk();
        $this->put(route('admin.categories.update', $category->id), [
            'name_ar' => 'أغذية ومونة', 'is_active' => '1', 'title_hint' => 'مكدوس بيتي',
            'fields' => [
                ['key' => 'النوع', 'type' => 'select', 'options' => 'طازج، معلب,مجمد', 'required' => '1'],
                ['key' => '', 'type' => 'text'],
                ['key' => 'الوزن', 'type' => 'number', 'hint' => 'مثال: 2'],
            ],
        ])->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertSame('أغذية ومونة', $category->name_ar);
        $this->assertFalse($category->has_condition);
        $this->assertSame(['النوع', 'الوزن'], array_column($category->fields, 'key'));
        $this->assertSame(['طازج', 'معلب', 'مجمد'], $category->fields[0]['options']);
        $this->assertTrue($category->fields[0]['required']);

        $this->getJson('/api/categories')->assertJsonPath('data.0.has_condition', false)
            ->assertJsonPath('data.0.fields.0.key', 'النوع')
            ->assertJsonPath('data.0.title_hint', 'مكدوس بيتي');
    }

    public function test_subcategory_inherits_or_overrides(): void
    {
        $category = $this->food();
        $sub = Subcategory::create(['category_id' => $category->id, 'name_ar' => 'مونة', 'is_active' => true]);
        $this->actingAs($this->admin())->get(route('admin.subcategories.edit', $sub->id))->assertOk();

        $data = ['name_ar' => 'مونة', 'is_active' => '1', 'condition_mode' => 'inherit', 'fields_mode' => 'inherit'];
        $this->put(route('admin.subcategories.update', $sub->id), $data)->assertSessionHasNoErrors();
        $this->assertNull($sub->fresh()->fields);
        $this->assertNull($sub->fresh()->has_condition);

        $this->put(route('admin.subcategories.update', $sub->id), ['fields_mode' => 'custom', 'condition_mode' => 'yes'] + $data);
        $this->assertSame([], $sub->fresh()->fields);
        $this->assertTrue($sub->fresh()->has_condition);
    }

    public function test_order_starts_at_zero_and_stays_unique(): void
    {
        $this->actingAs($this->admin());
        foreach (['أ', 'ب', 'ج'] as $name) {
            $this->post(route('admin.categories.store'), ['name_ar' => $name]);
        }
        $order = fn () => Category::orderBy('sort_order')->pluck('name_ar')->all();
        $this->assertSame(['أ', 'ب', 'ج'], $order());

        $last = Category::where('name_ar', 'ج')->first();
        $this->put(route('admin.categories.update', $last->id), ['name_ar' => 'ج', 'sort_order' => 0, 'is_active' => '1']);
        $this->assertSame(['ج', 'أ', 'ب'], $order());
        $this->assertSame([0, 1, 2], Category::orderBy('sort_order')->pluck('sort_order')->all());
    }

    public function test_required_fields_and_custom_rows_on_web_and_api(): void
    {
        $category = $this->food();
        $user = User::factory()->create(['is_verified' => true]);
        $wanted = ['listing_type' => 'wanted'];

        $this->actingAs($user)->get(route('listings.create'))->assertOk()->assertSee('SafqahFields', false);

        $this->postJson('/api/listings', $this->payload($category, ['fields_version' => '2']), [])
            ->assertStatus(422)->assertJsonValidationErrors('specs');
        // الباحث لا يُلزم، والتطبيق القديم لا يُمنع
        $this->postJson('/api/listings', $this->payload($category, $wanted + ['fields_version' => '2']))->assertCreated();
        $this->postJson('/api/listings', $this->payload($category))->assertCreated();

        $this->postJson('/api/listings', $this->payload($category, [
            'fields_version' => '2', 'specs' => json_encode(['الوزن' => '5 كغ', 'المصدر' => '<b>عفرين</b>']),
        ]))->assertCreated();
        $listing = Listing::latest('id')->first();
        $this->assertSame(['الوزن' => '5 كغ', 'المصدر' => 'عفرين'], $listing->specs);
        $this->assertFalse($listing->hasCondition());

        // تعديل من تطبيق قديم لا يمسح المواصفات
        $this->putJson("/api/listings/{$listing->id}", $this->payload($category))->assertOk();
        $this->assertSame('5 كغ', $listing->fresh()->specs['الوزن']);
    }

    public function test_website_edit_keeps_specs(): void
    {
        $category = $this->food();
        $user = User::factory()->create(['is_verified' => true]);
        $listing = Listing::create($this->payload($category) + [
            'user_id' => $user->id, 'status' => 'active', 'specs' => ['الوزن' => '5 كغ', 'المصدر' => 'عفرين'],
        ]);

        $this->actingAs($user)->get(route('listings.edit', $listing->id))->assertOk()->assertSee('editFieldsGrid', false);
        $this->put(route('listings.update', $listing->id), $this->payload($category))->assertSessionHasNoErrors();
        $this->assertCount(2, $listing->fresh()->specs);

        $this->put(route('listings.update', $listing->id), $this->payload($category, [
            'fields_version' => '2', 'dynamic_specs' => ['الوزن' => '7 كغ'], 'specs_keys' => ['التعبئة'], 'specs_values' => ['تنك'],
        ]))->assertSessionHasNoErrors();
        $this->assertSame(['الوزن' => '7 كغ', 'التعبئة' => 'تنك'], $listing->fresh()->specs);
    }

    public function test_welcome_follower_link_and_cleanup(): void
    {
        $seller = User::factory()->create(['is_verified' => false, 'name' => 'سمير']);
        $this->assertSame(0, $seller->inAppNotifications()->count());

        $seller->update(['is_verified' => true]);
        $seller->update(['name' => 'سمير علي']);
        $welcome = $seller->inAppNotifications()->where('type', 'welcome')->get();
        $this->assertCount(1, $welcome);
        $this->assertStringContainsString('سمير', $welcome[0]->title);

        $follower = User::factory()->create(['is_verified' => true]);
        $this->actingAs($follower)->postJson("/api/sellers/{$seller->id}/toggle-follow")->assertOk();
        $this->assertSame("/sellers/{$follower->id}", $seller->inAppNotifications()->where('type', 'new_follower')->value('action_url'));

        InAppNotification::where('type', 'welcome')->update(['is_read' => true]);
        $this->travel(8)->days();
        $this->artisan('listings:renewal')->assertOk();
        $this->assertSame(0, InAppNotification::where('type', 'welcome')->count());
        $this->assertSame(1, InAppNotification::where('type', 'new_follower')->count(), 'غير المفتوح يبقى');
    }

    public function test_guests_do_not_see_old_broadcasts(): void
    {
        $broadcast = AdminBroadcast::create([
            'admin_id' => $this->admin()->id, 'title' => 'قديم', 'message' => 'رسالة قديمة',
            'target_audience' => 'all', 'send_app' => true,
        ]);
        $broadcast->forceFill(['created_at' => now()->subDays(8)])->save();

        $this->getJson('/api/notifications/feed')->assertOk()
            ->assertJsonCount(0, 'data')->assertJsonPath('latest_broadcast_id', $broadcast->id);
    }
}
