<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/announcements')->assertRedirect('/login');
    }

    public function test_board_shows_pinned_first_then_newest(): void
    {
        $user = User::factory()->create();
        Announcement::factory()->for($user, 'author')->create(['title' => 'Older pinned', 'is_pinned' => true, 'created_at' => now()->subDays(5)]);
        Announcement::factory()->for($user, 'author')->create(['title' => 'Newest normal', 'created_at' => now()]);
        Announcement::factory()->for($user, 'author')->create(['title' => 'Older normal', 'created_at' => now()->subDay()]);

        $this->actingAs($user)->get('/announcements')
            ->assertOk()
            ->assertSeeInOrder(['Older pinned', 'Newest normal', 'Older normal']);
    }

    public function test_expired_notices_are_hidden(): void
    {
        $user = User::factory()->create();
        Announcement::factory()->for($user, 'author')->create(['title' => 'Still running']);
        Announcement::factory()->expired()->for($user, 'author')->create(['title' => 'Long gone']);

        $this->actingAs($user)->get('/announcements')
            ->assertSee('Still running')
            ->assertDontSee('Long gone');

        $this->assertSame(1, Announcement::active()->count());
    }

    public function test_expired_notice_page_is_hidden_from_other_employees(): void
    {
        $notice = Announcement::factory()->expired()->create();

        $this->actingAs(User::factory()->create())->get("/announcements/{$notice->id}")->assertForbidden();
        $this->actingAs($notice->author)->get("/announcements/{$notice->id}")->assertOk();
    }

    public function test_filter_by_category(): void
    {
        $user = User::factory()->create();
        Announcement::factory()->for($user, 'author')->create(['title' => 'Server upgrade', 'category' => 'it']);
        Announcement::factory()->for($user, 'author')->create(['title' => 'Holiday policy', 'category' => 'hr']);

        $this->actingAs($user)->get('/announcements?category=it')
            ->assertSee('Server upgrade')
            ->assertDontSee('Holiday policy');
    }

    public function test_employee_can_post_and_is_the_author(): void
    {
        $user = User::factory()->create();
        $someoneElse = User::factory()->create();

        $response = $this->actingAs($user)->post('/announcements', [
            'title' => 'Cake in the kitchen',
            'body' => 'Help yourselves!',
            'category' => 'events',
            'user_id' => $someoneElse->id, // must be ignored
            'is_pinned' => '1',            // must be ignored
        ]);

        $notice = Announcement::firstWhere('title', 'Cake in the kitchen');
        $response->assertRedirect("/announcements/{$notice->id}");
        $this->assertSame($user->id, $notice->user_id);
        $this->assertFalse($notice->is_pinned);
    }

    public function test_post_is_validated(): void
    {
        $this->actingAs(User::factory()->create())->post('/announcements', [
            'title' => str_repeat('a', 151),
            'body' => '',
            'category' => 'gossip',
            'expires_at' => now()->subDay()->toDateTimeString(),
        ])->assertSessionHasErrors(['title', 'body', 'category', 'expires_at']);
    }

    public function test_empty_category_defaults_to_general(): void
    {
        $this->actingAs(User::factory()->create())->post('/announcements', [
            'title' => 'No category', 'body' => 'Text', 'category' => '',
        ]);

        $this->assertSame('general', Announcement::firstWhere('title', 'No category')->category);
    }

    public function test_author_can_edit_and_delete_own_notice(): void
    {
        $notice = Announcement::factory()->create();

        $this->actingAs($notice->author)->put("/announcements/{$notice->id}", ['title' => 'Updated', 'body' => 'New text'])
            ->assertRedirect("/announcements/{$notice->id}");
        $this->assertSame('Updated', $notice->fresh()->title);

        $this->actingAs($notice->author)->delete("/announcements/{$notice->id}")->assertRedirect('/announcements');
        $this->assertModelMissing($notice);
    }

    public function test_user_cannot_edit_or_delete_someone_elses_notice(): void
    {
        $notice = Announcement::factory()->create(['title' => 'Original']);
        $other = User::factory()->create();

        $this->actingAs($other)->get("/announcements/{$notice->id}/edit")->assertForbidden();
        $this->actingAs($other)->put("/announcements/{$notice->id}", ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->actingAs($other)->delete("/announcements/{$notice->id}")->assertForbidden();

        $this->assertSame('Original', $notice->fresh()->title);
    }

    public function test_admin_can_edit_and_delete_any_notice(): void
    {
        $notice = Announcement::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put("/announcements/{$notice->id}", ['title' => 'Moderated', 'body' => 'Edited by admin'])->assertRedirect();
        $this->assertSame('Moderated', $notice->fresh()->title);

        $this->actingAs($admin)->delete("/announcements/{$notice->id}");
        $this->assertModelMissing($notice);
    }

    public function test_only_admins_can_pin(): void
    {
        $notice = Announcement::factory()->create();

        $this->actingAs($notice->author)->patch("/announcements/{$notice->id}/pin")->assertForbidden();
        $this->assertFalse($notice->fresh()->is_pinned);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->patchJson("/announcements/{$notice->id}/pin")
            ->assertOk()
            ->assertJson(['pinned' => true]);
        $this->assertTrue($notice->fresh()->is_pinned);

        $this->actingAs($admin)->patch("/announcements/{$notice->id}/pin")->assertRedirect();
        $this->assertFalse($notice->fresh()->is_pinned);
    }

    public function test_edit_buttons_only_show_to_allowed_users(): void
    {
        $notice = Announcement::factory()->create();

        $this->actingAs(User::factory()->create())->get("/announcements/{$notice->id}")
            ->assertDontSee('Edit</a>', false)
            ->assertDontSee('Pin to top');

        $this->actingAs(User::factory()->admin()->create())->get("/announcements/{$notice->id}")
            ->assertSee('Edit</a>', false)
            ->assertSee('Pin to top');
    }

    public function test_script_tags_are_escaped(): void
    {
        $user = User::factory()->create();
        $notice = Announcement::factory()->for($user, 'author')->create([
            'title' => '<script>alert(1)</script>',
            'body' => "<script>alert(2)</script>\nsecond line",
        ]);

        $this->actingAs($user)->get('/announcements')->assertDontSee('<script>alert(1)</script>', false);
        $this->actingAs($user)->get("/announcements/{$notice->id}")
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertSee('<br />', false);
    }

    public function test_dashboard_shows_latest_active_notices(): void
    {
        $user = User::factory()->create();
        Announcement::factory()->for($user, 'author')->create(['title' => 'Fresh news']);
        Announcement::factory()->expired()->for($user, 'author')->create(['title' => 'Stale news']);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Fresh news')
            ->assertDontSee('Stale news');
    }

    public function test_deleting_a_user_deletes_their_notices(): void
    {
        $notice = Announcement::factory()->create();
        $notice->author->delete();

        $this->assertModelMissing($notice);
    }
}
