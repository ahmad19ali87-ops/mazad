<?php
namespace Tests\Feature;
use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ShareButtonTest extends TestCase
{
    use RefreshDatabase;
    public function test_whatsapp_button_markup_is_intact(): void
    {
        $this->seed();
        $l = Listing::first();
        $l->update(['whatsapp' => '0999000111', 'status' => 'active']);
        $html = $this->get('/listings/' . $l->slug)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/onclick="if\(navigator\.clipboard\)\{navigator\.clipboard\.writeText\(\'[^"]*\'\)\.catch\(\(\)=>\{\}\);\}"/', $html);
    }
}
