<?php

namespace Tests\Feature\Security;

use App\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_news_metadata_cannot_escape_the_json_script_element(): void
    {
        $title = '</script><img src=x onerror=alert(1)>';
        $news = NewsPost::factory()->published()->create(['title_en' => $title, 'body_en' => '<p>Safe article</p>']);
        $html = $this->withSession(['locale' => 'en'])->get(route('news.show', $news))->assertOk()->getContent();

        $this->assertStringNotContainsString($title, $html);
        preg_match('~<script type="application/ld\\+json">(.*?)</script>~s', $html, $match);
        $data = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($title, $data['headline']);
    }

    public function test_existing_unsanitized_news_content_is_sanitized_before_rendering(): void
    {
        $news = NewsPost::factory()->published()->create([
            'body_en' => '<p><strong>Safe formatting</strong></p><script>alert(1)</script><img src="https://example.com/image.jpg" onerror="alert(2)">',
        ]);
        $this->withSession(['locale' => 'en'])->get(route('news.show', $news))->assertOk()
            ->assertSee('<strong>Safe formatting</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('onerror=', false);
    }
}
