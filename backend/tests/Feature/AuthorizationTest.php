<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase, MakesData;

    public function test_guests_cannot_read_posts(): void
    {
        $this->getJson('/api/posts')->assertUnauthorized();
    }

    public function test_pending_users_cannot_create_posts(): void
    {
        $pending = $this->makeUser('student', 'pending');
        $category = $this->makeCategory();

        $this->actingAs($pending, 'sanctum')
            ->postJson('/api/posts', ['title' => 'x', 'description' => 'y', 'category_id' => $category->id])
            ->assertForbidden();
    }

    public function test_user_id_and_expiry_cannot_be_mass_assigned(): void
    {
        $post = new Post(['user_id' => 99, 'expires_at' => now(), 'ratings_avg' => 5, 'title' => 'x']);

        $this->assertNull($post->user_id);
        $this->assertNull($post->expires_at);
        $this->assertNull($post->ratings_avg);
    }

    public function test_only_the_owner_can_edit_a_post(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $admin = $this->makeUser('admin');
        $category = $this->makeCategory();
        $post = $this->makePost($owner, $category);
        $payload = ['title' => 'Changed', 'description' => 'Changed', 'category_id' => $category->id];

        $this->actingAs($other, 'sanctum')->postJson("/api/posts/{$post->id}", $payload)->assertForbidden();
        $this->actingAs($admin, 'sanctum')->postJson("/api/posts/{$post->id}", $payload)->assertForbidden(); // admins do not edit others' posts
        $this->actingAs($owner, 'sanctum')->postJson("/api/posts/{$post->id}", $payload)->assertOk();

        $this->assertSame('Changed', $post->fresh()->title);
    }

    public function test_owner_and_admin_can_delete_a_post_but_other_students_cannot(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $admin = $this->makeUser('admin');
        $category = $this->makeCategory();
        $first = $this->makePost($owner, $category);
        $second = $this->makePost($owner, $category);

        $this->actingAs($other, 'sanctum')->deleteJson("/api/posts/{$first->id}")->assertForbidden();
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/posts/{$first->id}")->assertNoContent();
        $this->actingAs($owner, 'sanctum')->deleteJson("/api/posts/{$second->id}")->assertNoContent();

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_comment_author_and_post_come_from_the_session_and_url(): void
    {
        $owner = $this->makeUser();
        $commenter = $this->makeUser();
        $other = $this->makeUser();
        $post = $this->makePost($owner, $this->makeCategory());

        $this->actingAs($commenter, 'sanctum')
            ->postJson("/api/posts/{$post->id}/comments", ['body' => 'Hello', 'user_id' => $other->id, 'post_id' => 9999])
            ->assertCreated();

        $comment = Comment::firstOrFail();
        $this->assertSame($commenter->id, $comment->user_id);
        $this->assertSame($post->id, $comment->post_id);
    }

    public function test_comment_delete_rights(): void
    {
        $postOwner = $this->makeUser();
        $author = $this->makeUser();
        $stranger = $this->makeUser();
        $admin = $this->makeUser('admin');
        $post = $this->makePost($postOwner, $this->makeCategory());

        $comment = $this->makeComment($post, $author);
        $this->actingAs($stranger, 'sanctum')->deleteJson("/api/comments/{$comment->id}")->assertForbidden();
        $this->actingAs($author, 'sanctum')->deleteJson("/api/comments/{$comment->id}")->assertNoContent();

        $comment = $this->makeComment($post, $author);
        $this->actingAs($postOwner, 'sanctum')->deleteJson("/api/comments/{$comment->id}")->assertNoContent();

        $comment = $this->makeComment($post, $author);
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/comments/{$comment->id}")->assertNoContent();

        $this->assertDatabaseCount('comments', 0);
    }
}