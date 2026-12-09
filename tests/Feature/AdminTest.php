<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_cannot_open_admin_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/admin/reports')->assertForbidden();
    }

    public function test_admin_can_open_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/users/'.$other->id.'/edit')->assertOk();
        $this->actingAs($admin)->get('/admin/reports')->assertOk();
    }

    public function test_admin_can_update_user(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();

        $this->actingAs($admin)->patch('/admin/users/'.$other->id, [
            'name' => 'Renamed',
            'email' => $other->email,
            'username' => 'renamed_user',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('renamed_user', $other->refresh()->username);
    }

    public function test_admin_can_toggle_admin_rights(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();

        $this->actingAs($admin)->patch('/admin/users/'.$other->id.'/toggle-admin');

        $this->assertTrue($other->refresh()->is_admin);
    }

    public function test_admin_cannot_revoke_own_rights(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch('/admin/users/'.$admin->id.'/toggle-admin')
            ->assertSessionHasErrors('admin');

        $this->assertTrue($admin->refresh()->is_admin);
    }

    public function test_admin_can_delete_other_user_but_not_self(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();

        $this->actingAs($admin)->delete('/admin/users/'.$other->id);
        $this->assertModelMissing($other);

        $this->actingAs($admin)->delete('/admin/users/'.$admin->id)->assertSessionHasErrors('admin');
        $this->assertModelExists($admin);
    }

    public function test_admin_can_dismiss_reports(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create();
        $post->reports()->create(['user_id' => User::factory()->create()->id, 'reason' => 'Spam']);

        $this->actingAs($admin)->post('/admin/reports/'.$post->id.'/dismiss');

        $this->assertSame(0, $post->reports()->count());
        $this->assertModelExists($post);
    }
}
