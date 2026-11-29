<?php

namespace Tests\Feature;

use App\Mail\PostExpiringSoon;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class PostExpiryTest extends TestCase
{
    use RefreshDatabase, MakesData;

    public function test_new_post_expires_in_two_months_and_the_client_cannot_change_it(): void
    {
        $user = $this->makeUser();
        $category = $this->makeCategory();

        $this->actingAs($user, 'sanctum')->postJson('/api/posts', [
            'title' => 'Lost keys',
            'description' => 'Near the library',
            'category_id' => $category->id,
            'expires_at' => '2099-01-01 00:00:00', // an attack attempt: must be ignored
        ])->assertCreated();

        $post = Post::firstOrFail();
        $this->assertEqualsWithDelta(now()->addMonths(2)->timestamp, $post->expires_at->timestamp, 120);
    }

    public function test_editing_a_post_does_not_extend_its_expiry(): void
    {
        $owner = $this->makeUser();
        $category = $this->makeCategory();
        $post = $this->makePost($owner, $category);
        $before = $post->expires_at->timestamp;

        $this->actingAs($owner, 'sanctum')->postJson("/api/posts/{$post->id}", [
            'title' => 'New title',
            'description' => 'New description',
            'category_id' => $category->id,
            'expires_at' => '2099-01-01 00:00:00',
        ])->assertOk();

        $this->assertSame($before, $post->fresh()->expires_at->timestamp);
    }

    public function test_expired_posts_are_hidden_and_not_found(): void
    {
        $owner = $this->makeUser();
        $viewer = $this->makeUser();
        $post = $this->makePost($owner, $this->makeCategory(), ['expires_at' => now()->subMinute()]);

        $this->actingAs($viewer, 'sanctum')->getJson('/api/posts')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($viewer, 'sanctum')->getJson("/api/posts/{$post->id}")->assertNotFound();
    }

    public function test_command_warns_once_and_deletes_expired_posts_with_their_files(): void
    {
        Mail::fake();
        Storage::fake('local');

        $owner = $this->makeUser();
        $category = $this->makeCategory();
        $soon = $this->makePost($owner, $category, ['title' => 'Expires soon', 'expires_at' => now()->addDay()]);
        $gone = $this->makePost($owner, $category, ['title' => 'Already expired', 'expires_at' => now()->subMinute()]);

        Storage::disk('local')->put('posts/old.webp', 'x');
        $gone->images()->create(['image_path' => 'posts/old.webp', 'sort_order' => 0]);

        $this->artisan('posts:expire')->assertSuccessful();

        Mail::assertSent(PostExpiringSoon::class, 1);
        $this->assertDatabaseMissing('posts', ['id' => $gone->id]);
        Storage::disk('local')->assertMissing('posts/old.webp');
        $this->assertDatabaseHas('posts', ['id' => $soon->id]);
        $this->assertNotNull($soon->fresh()->expiry_warning_sent_at);

        // A second run must not send a second warning.
        $this->artisan('posts:expire')->assertSuccessful();
        Mail::assertSent(PostExpiringSoon::class, 1);
    }
}