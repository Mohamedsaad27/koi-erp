<?php

namespace Tests\Feature;

use App\Modules\Access\Models\User;
use App\Shared\Support\DisplayTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ArabicShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_is_arabic_rtl_with_no_raw_translation_keys(): void
    {
        $user = User::factory()->owner()->create(['name' => 'منى']);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('مرحبًا، منى')
            ->assertSee('تسجيل الخروج');

        $this->assertDoesNotMatchRegularExpression('/\b(ui|access::[a-z]+)\.[a-z_]+/', $response->getContent());
    }

    public function test_user_management_pages_have_no_raw_translation_keys(): void
    {
        $owner = User::factory()->owner()->create();
        $other = User::factory()->create();

        foreach ([route('access.users.index'), route('access.users.create'), route('access.users.edit', $other)] as $url) {
            $content = $this->actingAs($owner)->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/\b(ui|access::[a-z]+)\.[a-z_]+/', $content, $url);
        }
    }

    public function test_not_found_page_is_arabic(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('الصفحة غير موجودة');
    }

    public function test_unlisted_error_status_falls_back_to_an_arabic_page(): void
    {
        $response = $this->get('/logout');

        $response->assertStatus(405)
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('طلب غير صالح')
            ->assertSee('405');

        $this->assertDoesNotMatchRegularExpression('/\bui\.errors\./', $response->getContent());
    }

    public function test_almarai_is_the_self_hosted_base_font(): void
    {
        $appCss = file_get_contents(resource_path('css/app.css'));
        $fontsCss = file_get_contents(resource_path('css/fonts.css'));

        $this->assertStringContainsString("@import './fonts.css'", $appCss);
        $this->assertStringContainsString("--font-sans: 'Almarai'", $appCss);

        foreach ([300, 400, 700, 800] as $weight) {
            $this->assertStringContainsString("font-weight: {$weight};", $fontsCss);
            $this->assertFileExists(resource_path("fonts/almarai/almarai-{$weight}-arabic.woff2"));
        }

        $this->assertStringNotContainsString('fonts.googleapis.com', $appCss.$fontsCss);
    }

    public function test_timestamps_are_displayed_in_cairo_time(): void
    {
        $this->assertSame('01/07/2026 15:00', DisplayTime::dateTime(Carbon::parse('2026-07-01 12:00:00', 'UTC')));
        $this->assertSame('—', DisplayTime::dateTime(null));
    }
}
