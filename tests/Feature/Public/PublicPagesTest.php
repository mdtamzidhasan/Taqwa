<?php

namespace Tests\Feature\Public;

use App\Models\NewsPost;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_reachable(): void
    {
        $this->get(route('home'))->assertOk();
    }

    public function test_programs_index_is_reachable(): void
    {
        $this->get(route('programs.index'))->assertOk();
    }

    public function test_program_show_page_is_reachable_for_a_published_program(): void
    {
        $program = Program::factory()->published()->create();

        $this->get(route('programs.show', $program))->assertOk();
    }

    public function test_about_page_is_reachable(): void
    {
        $this->get(route('about'))->assertOk();
    }

    public function test_news_index_is_reachable(): void
    {
        $this->get(route('news.index'))->assertOk();
    }

    public function test_news_show_page_is_reachable_for_a_published_post(): void
    {
        $newsPost = NewsPost::factory()->published()->create();

        $this->get(route('news.show', $newsPost))->assertOk();
    }

    public function test_contact_page_is_reachable(): void
    {
        $this->get(route('contact'))->assertOk();
    }

    public function test_donate_page_is_reachable(): void
    {
        $this->get(route('donations.create'))->assertOk();
    }

    public function test_sitemap_is_reachable_and_is_xml(): void
    {
        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml');
    }

    public function test_robots_txt_is_reachable_and_references_sitemap(): void
    {
        $response = $this->get(route('robots'));

        $response->assertOk();
        $response->assertSee(route('sitemap'), false);
    }

    public function test_mobile_navigation_toggle_has_accessible_markup(): void
    {
        $response = $this->get(route('home'));

        $response->assertSee('aria-controls="mobile-menu"', false);
        $response->assertSee('id="mobile-menu"', false);
    }
}
