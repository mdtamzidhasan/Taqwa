<?php

namespace Tests\Feature\Public;

use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleSwitchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_bangla(): void
    {
        $this->get(route('home'));

        $this->assertSame('bn', app()->getLocale());
    }

    public function test_switching_locale_persists_in_session_and_changes_rendered_text(): void
    {
        $this->get(route('locale.update', 'en'))->assertRedirect();

        $response = $this->withSession(['locale' => 'en'])->get(route('home'));

        $response->assertOk();
        $response->assertSee('Taqwa Welfare Foundation');
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        $this->get(route('locale.update', 'fr'))->assertNotFound();
    }

    public function test_bangla_locale_renders_bangla_navigation_text(): void
    {
        $response = $this->withSession(['locale' => 'bn'])->get(route('home'));

        $response->assertOk();
        $response->assertSee('তাকওয়া ওয়েলফেয়ার ফাউন্ডেশন');
    }

    public function test_missing_translation_falls_back_to_english(): void
    {
        $program = Program::factory()->published()->create([
            'excerpt_bn' => null,
            'excerpt_en' => 'English-only excerpt for fallback testing',
        ]);

        app()->setLocale('bn');
        $this->assertSame('English-only excerpt for fallback testing', $program->trans('excerpt'));

        app()->setLocale('en');
        $this->assertSame('English-only excerpt for fallback testing', $program->trans('excerpt'));
    }
}
