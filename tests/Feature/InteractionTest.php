<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InteractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_like_can_be_toggled(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $this->actingAs($user)->postJson('/posts/'.$post->id.'/like')
            ->assertOk()
            ->assertJson(['liked' => true, 'count' => 1]);

        $this->actingAs($user)->postJson('/posts/'.$post->id.'/like')
            ->assertOk()
            ->assertJson(['liked' => false, 'count' => 0]);
    }

    public function test_user_can_comment_and_reply(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $this->actingAs($user)->post('/posts/'.$post->id.'/comments', ['body' => 'Nice coon']);
        $comment = $post->comments()->firstOrFail();

        $this->actingAs($user)->post('/posts/'.$post->id.'/comments', ['body' => 'Agreed', 'parent_id' => $comment->id]);

        $this->assertDatabaseHas('comments', ['post_id' => $post->id, 'parent_id' => $comment->id, 'body' => 'Agreed']);
    }

    public function test_comment_requires_body(): void
    {
        $post = Post::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post('/posts/'.$post->id.'/comments', ['body' => ''])
            ->assertSessionHasErrors('body');
    }

    public function test_user_can_report_post_once(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $this->actingAs($user)->post('/posts/'.$post->id.'/report', ['reason' => 'Spam']);
        $this->actingAs($user)->post('/posts/'.$post->id.'/report', ['reason' => 'Spam again']);

        $this->assertDatabaseCount('reports', 1);
    }

    public function test_user_cannot_report_own_post(): void
    {
        $post = Post::factory()->create();

        $this->actingAs($post->user)
            ->post('/posts/'.$post->id.'/report')
            ->assertForbidden();
    }

    public function test_follow_can_be_toggled(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($user)->post('/users/'.$target->id.'/follow');
        $this->assertTrue($user->following()->whereKey($target->id)->exists());

        $this->actingAs($user)->post('/users/'.$target->id.'/follow');
        $this->assertFalse($user->following()->whereKey($target->id)->exists());
    }

    public function test_user_cannot_follow_themselves(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/users/'.$user->id.'/follow');

        $this->assertSame(0, $user->following()->count());
    }

    public function test_guest_cannot_interact(): void
    {
        $post = Post::factory()->create();

        $this->post('/posts/'.$post->id.'/like')->assertRedirect('/login');
        $this->post('/posts/'.$post->id.'/comments', ['body' => 'Hi'])->assertRedirect('/login');
    }
}
