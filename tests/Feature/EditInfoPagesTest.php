<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\InfoPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditInfoPagesTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
            'title_ar' => 'من نحن الجديدة', 'title_en' => '', 'intro_ar' => 'مقدمة', 'intro_en' => '',
            'sections' => [
                7 => ['heading_ar' => 'ثانٍ في الرقم أول في الترتيب', 'body_ar' => "سطر أول\n\n<script>alert(1)</script>"],
                3 => ['heading_ar' => 'قسم آخر', 'heading_en' => 'Another', 'body_ar' => 'نص'],
            ],
        ];
    }

    public function test_only_admins_can_edit(): void
    {
        $this->actingAs(User::factory()->create())->post(route('admin.pages.update', 'about'), $this->payload())->assertForbidden();
        $this->assertFalse(InfoPages::isCustomized('about'));
    }

    public function test_admin_edits_a_page_and_restores_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.pages.index'))->assertOk()->assertSee('من نحن');
        $this->actingAs($admin)->get(route('admin.pages.edit', 'faq'))->assertOk()->assertSee('كيف أوثق حسابي؟');
        $this->get('/about?lang=ar')->assertOk()->assertSee('ماذا تجد في صفقه؟');

        $this->actingAs($admin)->post(route('admin.pages.update', 'about'), $this->payload())->assertSessionHasNoErrors();

        $this->get('/about?lang=ar')->assertOk()
            ->assertSeeInOrder(['من نحن الجديدة', 'ثانٍ في الرقم أول في الترتيب', 'سطر أول', 'قسم آخر'])
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)', false)
            ->assertDontSee('ماذا تجد في صفقه؟');
        // الإنجليزية الفارغة تعرض العربية
        $this->get('/about?lang=en')->assertOk()->assertSee('Another')->assertSee('من نحن الجديدة');

        $this->actingAs($admin)->post(route('admin.pages.reset', 'about'))->assertRedirect();
        $this->get('/about?lang=ar')->assertSee('ماذا تجد في صفقه؟');
    }

    public function test_unknown_page_and_empty_sections_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.pages.edit', 'nope'))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.pages.update', 'about'), ['title_ar' => 'عنوان'])->assertSessionHasErrors('sections');
    }
}
