<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class PostRatingTest extends TestCase
{
    use RefreshDatabase, MakesData;

    private function rate(User $user, Post $post, int|string|null $value)
    {
        return $this->actingAs($user, 'sanctum')->postJson("/api/posts/{$post->id}/rating", ['rating' => $value]);
    }

    public function test_owner_cannot_rate_their_own_post(): void
    {
        $owner = $this->makeUser();
        $post = $this->makePost($owner, $this->makeCategory());

        $this->rate($owner, $post, 5)->assertForbidden();
    }

    public function test_invalid_ratings_are_rejected(): void
    {
        $post = $this->makePost($this->makeUser(), $this->makeCategory());
        $rater = $this->makeUser();

        foreach ([0, 6, 'abc', null] as $bad) {
            $this->rate($rater, $post, $bad)->assertUnprocessable();
        }
    }

    public function test_rating_again_changes_the_vote_instead_of_adding_one(): void
    {
        $post = $this->makePost($this->makeUser(), $this->makeCategory());
        $rater = $this->makeUser();

        $this->rate($rater, $post, 4)->assertOk();
        $this->rate($rater, $post, 2)->assertOk();

        $post->refresh();
        $this->assertSame(1, $post->ratings_count);
        $this->assertEquals(2.0, $post->ratings_avg);
    }

    public function test_expired_posts_cannot_be_rated(): void
    {
        $post = $this->makePost($this->makeUser(), $this->makeCategory(), ['expires_at' => now()->subMinute()]);

        $this->rate($this->makeUser(), $post, 4)->assertNotFound();
    }

    public function test_post_becomes_unreliable_after_three_low_ratings_and_recovers(): void
    {
        $post = $this->makePost($this->makeUser(), $this->makeCategory());
        $raters = [$this->makeUser(), $this->makeUser(), $this->makeUser()];

        // Two low ratings are not enough.
        $this->rate($raters[0], $post, 1)->assertOk();
        $this->rate($raters[1], $post, 1)->assertOk();
        $post->refresh();
        $this->assertNull($post->low_rated_at);
        $this->assertSame(2, $post->ratings_count);

        // The third one marks it, and the countdown is 14 days.
        $this->rate($raters[2], $post, 1)->assertOk();
        $post->refresh();
        $this->assertNotNull($post->low_rated_at);
        $this->assertEqualsWithDelta(now()->addDays(14)->timestamp, $post->expires_at->timestamp, 120);

        // Everyone changes their vote to 5: back to the normal two-month life.
        foreach ($raters as $rater) {
            $this->rate($rater, $post, 5)->assertOk();
        }
        $post->refresh();
        $this->assertNull($post->low_rated_at);
        $this->assertSame(3, $post->ratings_count);
        $this->assertEqualsWithDelta($post->created_at->copy()->addMonths(2)->timestamp, $post->expires_at->timestamp, 5);
    }

    public function test_the_authors_trust_record_survives_deleting_the_post(): void
    {
        $owner = $this->makeUser();
        $post = $this->makePost($owner, $this->makeCategory());

        foreach ([$this->makeUser(), $this->makeUser(), $this->makeUser()] as $rater) {
            $this->rate($rater, $post, 5)->assertOk();
        }
        $this->assertSame(15, $owner->fresh()->rating_sum);
        $this->assertSame(3, $owner->fresh()->rating_count);

        $this->actingAs($owner, 'sanctum')->deleteJson("/api/posts/{$post->id}")->assertNoContent();

        $this->assertSame(15, $owner->fresh()->rating_sum);
        $this->assertSame(3, $owner->fresh()->rating_count);
    }
}