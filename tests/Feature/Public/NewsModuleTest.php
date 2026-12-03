<?php

namespace Tests\Feature\Public;

use App\Enums\ContentStatus;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Support\UniqueSlugGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_published_story_with_a_future_published_at_date_is_not_yet_publicly_visible(): void
    {
        $newsPost = NewsPost::factory()->create([
            'status' => ContentStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $this->withSession(['locale' => 'en'])->get(route('news.show', $newsPost))->assertNotFound();

        $response = $this->withSession(['locale' => 'en'])->get(route('news.index'));
        $response->assertOk();
        $response->assertDontSee($newsPost->title_en);
    }

    public function test_a_published_story_with_a_past_published_at_date_is_publicly_visible(): void
    {
        $newsPost = NewsPost::factory()->create([
            'status' => ContentStatus::Published,
            'published_at' => now()->subHour(),
        ]);

        $this->get(route('news.show', $newsPost))->assertOk();
    }

    public function test_two_stories_with_the_same_title_receive_distinct_unique_slugs(): void
    {
        $slugOne = UniqueSlugGenerator::generate(NewsPost::class, 'Ramadan Food Drive');
        NewsPost::factory()->create(['slug' => $slugOne]);

        $slugTwo = UniqueSlugGenerator::generate(NewsPost::class, 'Ramadan Food Drive');
        NewsPost::factory()->create(['slug' => $slugTwo]);

        $this->assertNotSame($slugOne, $slugTwo);
        $this->assertSame('ramadan-food-drive', $slugOne);
        $this->assertSame('ramadan-food-drive-2', $slugTwo);
    }

    public function test_slug_uniqueness_is_preserved_even_against_soft_deleted_stories(): void
    {
        $slugOne = UniqueSlugGenerator::generate(NewsPost::class, 'Winter Relief');
        $newsPost = NewsPost::factory()->create(['slug' => $slugOne]);
        $newsPost->delete();

        $slugTwo = UniqueSlugGenerator::generate(NewsPost::class, 'Winter Relief');

        $this->assertNotSame($slugOne, $slugTwo);
    }

    public function test_excerpt_falls_back_to_english_when_the_bangla_translation_is_missing(): void
    {
        $newsPost = NewsPost::factory()->create([
            'excerpt_bn' => null,
            'excerpt_en' => 'English-only excerpt',
        ]);

        app()->setLocale('bn');
        $this->assertSame('English-only excerpt', $newsPost->trans('excerpt'));

        app()->setLocale('en');
        $this->assertSame('English-only excerpt', $newsPost->trans('excerpt'));
    }

    public function test_news_index_can_be_filtered_by_category(): void
    {
        $categoryA = NewsCategory::factory()->create(['slug' => 'events']);
        $categoryB = NewsCategory::factory()->create(['slug' => 'announcements']);

        $inCategoryA = NewsPost::factory()->published()->create(['news_category_id' => $categoryA->id]);
        $inCategoryB = NewsPost::factory()->published()->create(['news_category_id' => $categoryB->id]);

        $response = $this->withSession(['locale' => 'en'])->get(route('news.index', ['category' => 'events']));

        $response->assertOk();
        $response->assertSee($inCategoryA->title_en);
        $response->assertDontSee($inCategoryB->title_en);
    }

    public function test_news_index_search_matches_title(): void
    {
        $match = NewsPost::factory()->published()->create(['title_en' => 'Unique Flood Relief Update']);
        $noMatch = NewsPost::factory()->published()->create(['title_en' => 'Completely Different Story']);

        $response = $this->withSession(['locale' => 'en'])->get(route('news.index', ['search' => 'Flood Relief']));

        $response->assertOk();
        $response->assertSee($match->title_en);
        $response->assertDontSee($noMatch->title_en);
    }

    public function test_featured_stories_appear_on_the_unfiltered_news_index(): void
    {
        $featured = NewsPost::factory()->published()->create(['is_featured' => true]);

        $response = $this->withSession(['locale' => 'en'])->get(route('news.index'));

        $response->assertOk();
        $response->assertSeeText($featured->title_en);
    }

    public function test_related_stories_share_the_same_category(): void
    {
        $category = NewsCategory::factory()->create();
        $main = NewsPost::factory()->published()->create(['news_category_id' => $category->id]);
        $related = NewsPost::factory()->published()->create(['news_category_id' => $category->id]);
        $unrelated = NewsPost::factory()->published()->create();

        $response = $this->withSession(['locale' => 'en'])->get(route('news.show', $main));

        $response->assertOk();
        $response->assertSee($related->title_en);
        $response->assertDontSee($unrelated->title_en);
    }

    public function test_news_show_page_exposes_open_graph_and_twitter_card_metadata(): void
    {
        $newsPost = NewsPost::factory()->published()->create();

        $response = $this->get(route('news.show', $newsPost));

        $response->assertOk();
        $response->assertSee('property="og:title"', false);
        $response->assertSee('name="twitter:card"', false);
    }
}
