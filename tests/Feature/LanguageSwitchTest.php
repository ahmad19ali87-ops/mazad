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

    public function test_unknown_language_is_rejected(): void
    {
        $this->get('/lang/fr')->assertNotFound();
    }
}
