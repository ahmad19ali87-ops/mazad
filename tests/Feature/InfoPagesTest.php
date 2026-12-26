<?php

namespace Tests\Feature;

use App\Support\InfoPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfoPagesTest extends TestCase
{
    use RefreshDatabase;

    private const PATHS = ['about' => 'about', 'safety' => 'safety', 'prohibited-ads' => 'prohibited', 'faq' => 'faq', 'delete-account' => 'delete-account'];

    public function test_pages_open_for_guests_in_both_languages(): void
    {
        foreach (self::PATHS as $path => $key) {
            $this->get("/{$path}?lang=ar")->assertOk()->assertSee(InfoPages::PAGES[$key]['title']);
            $english = json_decode(file_get_contents(lang_path('en.json')), true);
            $this->get("/{$path}?lang=en")->assertOk()->assertSee($english[InfoPages::PAGES[$key]['title']]);
        }
    }

    public function test_every_text_has_an_english_translation(): void
    {
        $english = json_decode(file_get_contents(lang_path('en.json')), true);
        foreach (InfoPages::PAGES as $page) {
            $texts = [$page['title'], $page['intro']];
            foreach ($page['sections'] as [$heading, $items]) {
                array_push($texts, $heading, ...$items);
            }
            foreach ($texts as $text) {
                $this->assertArrayHasKey($text, $english);
            }
        }
    }

    public function test_error_pages_render(): void
    {
        $this->assertStringContainsString('انتهت صلاحية الصفحة', view('errors.419')->render());
        $this->assertStringContainsString('محاولات كثيرة', view('errors.429')->render());
    }
}
