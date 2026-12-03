<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class NewsPostWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function userWithPermissions(array $permissions): User
    {
        foreach (array_merge($permissions, ['dashboard.view']) as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::findOrCreate('Role-'.md5(implode(',', $permissions)), 'web');
        $role->syncPermissions(array_merge($permissions, ['dashboard.view']));

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    protected function editor(): User
    {
        return $this->userWithPermissions(['news.view', 'news.create', 'news.update', 'news.submit']);
    }

    protected function approver(): User
    {
        return $this->userWithPermissions(['news.view', 'news.approve', 'news.publish', 'news.archive']);
    }

    public function test_a_new_story_is_created_as_a_draft(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->post(route('admin.news.store'), [
            'title_bn' => 'বাংলা শিরোনাম',
            'title_en' => 'English Title',
            'body_bn' => '<p>বাংলা বডি</p>',
            'body_en' => '<p>English body</p>',
        ]);

        $newsPost = NewsPost::first();
        $response->assertRedirect(route('admin.news.show', $newsPost));
        $this->assertSame(ContentStatus::Draft, $newsPost->status);
        $this->assertSame($editor->id, $newsPost->created_by);
    }

    public function test_full_workflow_draft_to_pending_review_to_published(): void
    {
        $editor = $this->editor();
        $approver = $this->approver();

        $newsPost = NewsPost::factory()->create(['status' => ContentStatus::Draft, 'created_by' => $editor->id]);

        $this->actingAs($editor)
            ->post(route('admin.news.submit', $newsPost))
            ->assertRedirect(route('admin.news.show', $newsPost));

        $newsPost->refresh();
        $this->assertSame(ContentStatus::PendingReview, $newsPost->status);
        $this->assertSame($editor->id, $newsPost->submitted_by);

        $this->actingAs($approver)
            ->post(route('admin.news.approve', $newsPost))
            ->assertRedirect(route('admin.news.show', $newsPost));

        $newsPost->refresh();
        $this->assertSame(ContentStatus::Published, $newsPost->status);
        $this->assertNotNull($newsPost->published_at);
        $this->assertSame($approver->id, $newsPost->published_by);

        $this->assertDatabaseHas('content_review_logs', [
            'reviewable_type' => NewsPost::class,
            'reviewable_id' => $newsPost->id,
            'action' => 'submitted',
        ]);
        $this->assertDatabaseHas('content_review_logs', [
            'reviewable_type' => NewsPost::class,
            'reviewable_id' => $newsPost->id,
            'action' => 'approved',
        ]);
    }

    public function test_a_pending_story_can_be_rejected_with_a_reason(): void
    {
        $approver = $this->approver();
        $newsPost = NewsPost::factory()->create(['status' => ContentStatus::PendingReview]);

        $this->actingAs($approver)
            ->post(route('admin.news.reject', $newsPost), ['rejection_reason' => 'Needs more detail.'])
            ->assertRedirect(route('admin.news.show', $newsPost));

        $newsPost->refresh();
        $this->assertSame(ContentStatus::Rejected, $newsPost->status);
        $this->assertSame('Needs more detail.', $newsPost->rejection_reason);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $approver = $this->approver();
        $newsPost = NewsPost::factory()->create(['status' => ContentStatus::PendingReview]);

        $this->actingAs($approver)
            ->post(route('admin.news.reject', $newsPost), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(ContentStatus::PendingReview, $newsPost->fresh()->status);
    }

    public function test_a_published_story_can_be_archived_and_republished(): void
    {
        $approver = $this->approver();
        $newsPost = NewsPost::factory()->create(['status' => ContentStatus::Published, 'published_at' => now()]);

        $this->actingAs($approver)->post(route('admin.news.archive', $newsPost))
            ->assertRedirect(route('admin.news.show', $newsPost));
        $this->assertSame(ContentStatus::Archived, $newsPost->fresh()->status);

        $this->actingAs($approver)->post(route('admin.news.publish', $newsPost))
            ->assertRedirect(route('admin.news.show', $newsPost));
        $this->assertSame(ContentStatus::Published, $newsPost->fresh()->status);
    }

    public function test_cannot_approve_a_story_that_is_not_pending_review(): void
    {
        $approver = $this->approver();
        $newsPost = NewsPost::factory()->create(['status' => ContentStatus::Draft]);

        $this->actingAs($approver)
            ->post(route('admin.news.approve', $newsPost))
            ->assertForbidden();

        $this->assertSame(ContentStatus::Draft, $newsPost->fresh()->status);
    }

    public function test_user_without_news_approve_permission_cannot_approve(): void
    {
        $editor = $this->editor();
        $newsPost = NewsPost::factory()->create(['status' => ContentStatus::PendingReview]);

        $this->actingAs($editor)
            ->post(route('admin.news.approve', $newsPost))
            ->assertForbidden();

        $this->assertSame(ContentStatus::PendingReview, $newsPost->fresh()->status);
    }

    public function test_guest_cannot_reach_the_admin_news_dashboard(): void
    {
        $this->get(route('admin.news.index'))->assertRedirect(route('login'));
    }

    public function test_member_without_any_permissions_cannot_reach_the_admin_news_dashboard(): void
    {
        Role::findOrCreate('Member', 'web');
        $member = User::factory()->create();
        $member->assignRole('Member');

        $this->actingAs($member)->get(route('admin.news.index'))->assertForbidden();
    }

    public function test_dashboard_access_alone_is_not_enough_without_news_view_permission(): void
    {
        $user = $this->userWithPermissions([]);

        $this->actingAs($user)->get(route('admin.news.index'))->assertForbidden();
    }
}
