<?php

namespace Tests\Feature;

use App\Models\Announcement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AnnouncementScreenTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_the_screens_need_the_permission(): void
    {
        foreach (['/admin/announcements', '/admin/announcements/data', '/admin/announcements/create', '/admin/announcements/export'] as $page) {
            auth()->logout();
            $this->get($page)->assertRedirect(route('login'));
            $this->actingAs($this->createUser())->get($page)->assertForbidden();
        }

        $this->post('/admin/announcements', ['title' => 'intruder', 'body' => 'text'])->assertForbidden();
        $this->assertDatabaseMissing('announcements', ['title' => 'intruder']);
    }

    public function test_a_role_with_the_permission_gets_in(): void
    {
        $this->actingAs($this->createUserWithPermissions(['admin.access', 'announcements.manage']))
            ->get('/admin/announcements')
            ->assertOk()
            ->assertSee(__('views.admin.announcements.title'));
    }

    public function test_rows_are_listed_and_searched(): void
    {
        Announcement::factory()->create(['title' => 'first']);
        Announcement::factory()->create(['title' => 'second']);

        $this->actingAs($this->createAdmin())
            ->getJson('/admin/announcements/data?search[value]=seco')
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1);
    }

    public function test_a_record_can_be_created_changed_and_deleted(): void
    {
        $this->actingAs($this->createAdmin());

        $this->post('/admin/announcements', ['title' => 'first', 'body' => 'The text.'])->assertRedirect(route('admin.announcements.index'));
        $record = Announcement::where('title', 'first')->firstOrFail();

        $this->put("/admin/announcements/{$record->id}", ['title' => 'changed', 'body' => 'The text.'])->assertSessionHasNoErrors();
        $this->assertSame('changed', $record->fresh()?->title);

        $this->delete("/admin/announcements/{$record->id}")->assertRedirect(route('admin.announcements.index'));
        $this->assertNull(Announcement::find($record->id));
    }

    public function test_the_title_and_the_text_are_required(): void
    {
        $this->actingAs($this->createAdmin())
            ->post('/admin/announcements', ['title' => '', 'body' => ''])
            ->assertSessionHasErrors(['title', 'body']);
    }

    public function test_readers_see_the_newest_first_with_recent_ones_marked_new(): void
    {
        Announcement::create(['title' => 'Old news', 'body' => 'Long ago.'])->forceFill(['created_at' => now()->subDays(30)])->save();
        Announcement::create(['title' => 'Fresh news', 'body' => 'Today.']);

        $page = $this->actingAs($this->createAdmin())->get(route('announcements'))->assertOk();

        $page->assertSeeInOrder(['Fresh news', __('views.announcements.new'), 'Old news']);
        $this->assertSame(1, substr_count($page->getContent(), 'class="badge-new"'));
    }

    public function test_an_empty_list_invites_managers_to_write_the_first(): void
    {
        $this->actingAs($this->createAdmin())->get(route('announcements'))
            ->assertSee(__('views.announcements.write_first'))
            ->assertSee(route('admin.announcements.create'), false);
    }
}
