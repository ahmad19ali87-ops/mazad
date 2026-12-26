<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Listing;
use App\Models\User;
use App\Services\SecureFileUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class WatermarkAndViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_photo_is_resized_and_watermarked_in_the_corner(): void
    {
        $service = app(SecureFileUploadService::class);
        $photo = UploadedFile::fake()->image('big.jpg', 3200, 2400);

        $plain = storage_path('app/public/' . $service->storeSafely($photo, 'test-wm', 'jpg'));
        $marked = storage_path('app/public/' . $service->storeSafely($photo, 'test-wm', 'jpg', listingPhoto: true));

        $this->assertSame([3200, 2400], array_slice(getimagesize($plain), 0, 2));
        $this->assertSame([1600, 1200], array_slice(getimagesize($marked), 0, 2));

        // الصورة الأصلية سوداء: الشعار يفتّح الزاوية السفلية فقط
        $image = imagecreatefromjpeg($marked);
        $brightest = function (int $x0, int $y0) use ($image): int {
            $max = 0;
            for ($x = $x0; $x < $x0 + 220; $x += 2) {
                for ($y = $y0; $y < $y0 + 220; $y += 2) {
                    $max = max($max, imagecolorat($image, $x, $y) & 0xFF);
                }
            }
            return $max;
        };
        $this->assertGreaterThan(100, $brightest(1360, 960));
        $this->assertLessThan(20, $brightest(0, 0));
        $this->assertLessThan(20, $brightest(690, 490));

        @unlink($plain);
        @unlink($marked);
        @rmdir(dirname($plain));
    }

    public function test_views_count_once_per_visitor_and_skip_the_owner(): void
    {
        $owner = User::factory()->create();
        $category = Category::create(['name_ar' => 'سيارات', 'is_active' => true]);
        $governorate = Governorate::create(['name_ar' => 'دمشق', 'name_en' => 'Damascus', 'slug' => 'damascus']);
        $listing = Listing::create([
            'user_id' => $owner->id, 'category_id' => $category->id, 'governorate_id' => $governorate->id,
            'title' => 'سيارة للبيع', 'slug' => 'car-1', 'description' => 'وصف كاف للإعلان التجريبي',
            'price' => 100, 'currency' => 'USD', 'status' => 'active',
        ]);

        $this->getJson("/api/listings/{$listing->id}")->assertOk();
        $this->getJson("/api/listings/{$listing->id}")->assertOk();
        $this->assertSame(1, $listing->fresh()->views_count);

        $this->actingAs(User::factory()->create())->get('/listings/car-1')->assertOk();
        $this->assertSame(2, $listing->fresh()->views_count);

        $this->actingAs($owner)->get('/listings/car-1')->assertOk();
        $this->assertSame(2, $listing->fresh()->views_count);
    }
}
