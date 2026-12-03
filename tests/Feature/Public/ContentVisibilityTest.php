<?php

namespace Tests\Feature\Public;

use App\Enums\ContentStatus;
use App\Models\NewsPost;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_program_returns_404_on_public_show_route(): void
    {
        $program = Program::factory()->create(['status' => ContentStatus::Draft]);

        $this->get(route('programs.show', $program))->assertNotFound();
    }

    public function test_pending_review_program_returns_404_on_public_show_route(): void
    {
        $program = Program::factory()->create(['status' => ContentStatus::PendingReview]);

        $this->get(route('programs.show', $program))->assertNotFound();
    }

    public function test_published_program_is_visible_and_draft_program_is_excluded_from_index(): void
    {
        $published = Program::factory()->published()->create();
        $draft = Program::factory()->create(['status' => ContentStatus::Draft]);

        $response = $this->withSession(['locale' => 'en'])->get(route('programs.index'));

        $response->assertOk();
        $response->assertSee($published->title_en);
        $response->assertDontSee($draft->title_en);
    }

    public function test_draft_news_post_returns_404_on_public_show_route(): void
    {
        $newsPost = NewsPost::factory()->create(['status' => ContentStatus::Draft]);

        $this->get(route('news.show', $newsPost))->assertNotFound();
    }

    public function test_published_news_post_is_visible_and_draft_post_is_excluded_from_index(): void
    {
        $published = NewsPost::factory()->published()->create();
        $draft = NewsPost::factory()->create(['status' => ContentStatus::Draft]);

        $response = $this->withSession(['locale' => 'en'])->get(route('news.index'));

        $response->assertOk();
        $response->assertSee($published->title_en);
        $response->assertDontSee($draft->title_en);
    }
}
