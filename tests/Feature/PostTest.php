<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_text_post(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/posts', ['body' => 'Hello world'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('posts', ['user_id' => $user->id, 'body' => 'Hello world']);
    }

    public function test_user_can_create_image_post(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/posts', [
            'image' => UploadedFile::fake()->image('coon.jpg'),
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        Storage::disk('public')->assertExists($post->image_path);
    }

    public function test_empty_post_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/posts', [])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_unverified_user_cannot_post(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->post('/posts', ['body' => 'Hello'])
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_admin_can_post_as_another_user(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();

        $this->actingAs($admin)->post('/posts', ['body' => 'Posted for you', 'post_as' => $other->id]);

        $this->assertDatabaseHas('posts', ['user_id' => $other->id, 'body' => 'Posted for you']);
    }

    public function test_regular_user_cannot_post_as_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post('/posts', ['body' => 'Sneaky', 'post_as' => $other->id]);

        $this->assertDatabaseHas('posts', ['user_id' => $user->id, 'body' => 'Sneaky']);
        $this->assertDatabaseMissing('posts', ['user_id' => $other->id]);
    }

    public function test_user_can_delete_own_post(): void
    {
        $post = Post::factory()->create();

        $this->actingAs($post->user)->delete('/posts/'.$post->id);

        $this->assertModelMissing($post);
    }

    public function test_user_cannot_delete_someone_elses_post(): void
    {
        $post = Post::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete('/posts/'.$post->id)
            ->assertForbidden();

        $this->assertModelExists($post);
    }

    public function test_admin_can_delete_any_post(): void
    {
        $post = Post::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->delete('/posts/'.$post->id);

        $this->assertModelMissing($post);
    }
}
