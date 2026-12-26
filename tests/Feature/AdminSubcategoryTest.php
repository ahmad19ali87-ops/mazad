<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSubcategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_subcategory_with_or_without_english_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name_ar' => 'مفقودات', 'is_active' => true]);

        foreach ([['name_ar' => 'أشياء ضائعة'], ['name_ar' => 'أشياء معثور عليها', 'name_en' => 'Found items']] as $data) {
            $this->actingAs($admin)
                ->post(route('admin.subcategories.store'), $data + ['category_id' => $category->id])
                ->assertRedirect()
                ->assertSessionHas('success');
        }

        $this->assertSame(2, Subcategory::where('category_id', $category->id)->count());
    }
}
