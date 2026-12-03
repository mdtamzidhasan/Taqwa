<?php

namespace Tests\Feature\Admin;

use App\Models\NewsPost;
use App\Models\User;
use App\Services\Content\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class NewsPostSanitizationTest extends TestCase
{
    use RefreshDatabase;

    protected function editor(): User
    {
        foreach (['dashboard.view', 'news.view', 'news.create', 'news.update'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::findOrCreate('News Editor', 'web');
        $role->syncPermissions(['dashboard.view', 'news.view', 'news.create', 'news.update']);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_script_tags_are_stripped_from_the_stored_body_on_create(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post(route('admin.news.store'), [
            'title_bn' => 'শিরোনাম',
            'title_en' => 'Title',
            'body_bn' => '<p>Safe</p><script>alert("xss")</script>',
            'body_en' => '<p>Safe</p><script>alert("xss")</script>',
        ]);

        $newsPost = NewsPost::firstOrFail();

        $this->assertStringNotContainsString('<script', $newsPost->body_en);
        $this->assertStringNotContainsString('alert', $newsPost->body_en);
        $this->assertStringContainsString('<p>Safe</p>', $newsPost->body_en);
    }

    public function test_inline_event_handlers_and_javascript_urls_are_stripped(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post(route('admin.news.store'), [
            'title_bn' => 'শিরোনাম',
            'title_en' => 'Title',
            'body_bn' => '<p onclick="steal()">Click</p>',
            'body_en' => '<p onclick="steal()">Click</p><a href="javascript:alert(1)">bad link</a><img src="javascript:alert(1)" onerror="alert(2)">',
        ]);

        $newsPost = NewsPost::firstOrFail();

        $this->assertStringNotContainsString('onclick', $newsPost->body_en);
        $this->assertStringNotContainsString('javascript:', $newsPost->body_en);
        $this->assertStringNotContainsString('onerror', $newsPost->body_en);
    }

    public function test_safe_formatting_tags_survive_sanitization(): void
    {
        $editor = $this->editor();

        $body = '<p><strong>Bold</strong> and <em>italic</em> with a <a href="https://example.com">link</a>.</p><ul><li>Item</li></ul>';

        $this->actingAs($editor)->post(route('admin.news.store'), [
            'title_bn' => 'শিরোনাম',
            'title_en' => 'Title',
            'body_bn' => $body,
            'body_en' => $body,
        ]);

        $newsPost = NewsPost::firstOrFail();

        $this->assertStringContainsString('<strong>Bold</strong>', $newsPost->body_en);
        $this->assertStringContainsString('<em>italic</em>', $newsPost->body_en);
        $this->assertStringContainsString('href="https://example.com"', $newsPost->body_en);
        $this->assertStringContainsString('<li>Item</li>', $newsPost->body_en);
    }

    public function test_sanitization_is_applied_again_on_update_regardless_of_client_input(): void
    {
        $editor = $this->editor();
        $newsPost = NewsPost::factory()->create(['created_by' => $editor->id]);

        $this->actingAs($editor)->put(route('admin.news.update', $newsPost), [
            'title_bn' => $newsPost->title_bn,
            'title_en' => $newsPost->title_en,
            'body_bn' => '<p>Updated</p><script>alert(1)</script>',
            'body_en' => '<p>Updated</p><script>alert(1)</script>',
        ]);

        $this->assertStringNotContainsString('<script', $newsPost->fresh()->body_en);
    }

    public function test_sanitizer_service_never_trusts_input_directly(): void
    {
        $sanitizer = app(HtmlSanitizer::class);

        $result = $sanitizer->sanitize('<div><script>alert(1)</script><style>body{display:none}</style><iframe src="javascript:alert(1)"></iframe></div>');

        $this->assertStringNotContainsString('<script', $result);
        $this->assertStringNotContainsString('<style', $result);
        $this->assertStringNotContainsString('<iframe', $result);
    }
}
