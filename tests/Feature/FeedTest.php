<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_see_the_feed(): void
    {
        Post::factory()->create(['body' => 'Hello coons']);

        $this->get('/feed')->assertOk()->assertSee('Hello coons');
    }

    public function test_unverified_user_is_sent_to_verification(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/feed')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_following_filter_only_shows_followed_users(): void
    {
        $user = User::factory()->create();
        $followed = User::factory()->create();
        $user->following()->attach($followed->id);

        Post::factory()->for($followed)->create(['body' => 'From a friend']);
        Post::factory()->create(['body' => 'From a stranger']);

        $this->actingAs($user)
            ->get('/feed?filter=following')
            ->assertOk()
            ->assertSee('From a friend')
            ->assertDontSee('From a stranger');
    }

    public function test_feed_can_be_loaded_as_json(): void
    {
        Post::factory()->count(3)->create();

        $this->getJson('/feed')->assertOk()->assertJsonStructure(['html', 'nextPageUrl']);
    }

    public function test_public_profile_shows_user_posts(): void
    {
        $author = User::factory()->create(['username' => 'coon_fan']);
        Post::factory()->for($author)->create(['body' => 'My first post']);

        $this->get('/profile/coon_fan')->assertOk()->assertSee('My first post');
    }

    public function test_followers_list_requires_login(): void
    {
        $author = User::factory()->create(['username' => 'coon_fan']);

        $this->get('/profile/coon_fan/followers')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/profile/coon_fan/followers')->assertOk();
    }
}
