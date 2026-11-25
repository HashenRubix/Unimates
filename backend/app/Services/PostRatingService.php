<?php

namespace App\Services;

use App\Models\Post;
use App\Models\PostRating;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// The one place that changes ratings, the post's average and the post's expiry date.
class PostRatingService
{
    // Add or change one user's rating of a post.
    public function rate(Post $post, User $rater, int $value): void
    {
        DB::transaction(function () use ($post, $rater, $value) {
            // Lock the post row so two ratings at the same time cannot corrupt the average.
            $post = Post::whereKey($post->id)->lockForUpdate()->firstOrFail();

            $existing = PostRating::where('post_id', $post->id)->where('user_id', $rater->id)->first();

            if ($existing) {
                $delta = $value - $existing->rating;
                $existing->update(['rating' => $value]);

                if ($delta !== 0) {
                    User::whereKey($post->user_id)->increment('rating_sum', $delta);
                }
            } else {
                $new = new PostRating(['rating' => $value]);
                $new->post_id = $post->id;   // from the URL, never from the body
                $new->user_id = $rater->id;  // from the session, never from the body
                $new->save();

                User::whereKey($post->user_id)->increment('rating_sum', $value, [
                    'rating_count' => DB::raw('rating_count + 1'),
                ]);
            }

            $this->refresh($post);
        });
    }

    // Withdraw the user's own rating.
    public function unrate(Post $post, User $rater): void
    {
        DB::transaction(function () use ($post, $rater) {
            $post = Post::whereKey($post->id)->lockForUpdate()->firstOrFail();

            $existing = PostRating::where('post_id', $post->id)->where('user_id', $rater->id)->first();
            if (! $existing) {
                return;
            }

            $stars = $existing->rating;
            $existing->delete();

            User::whereKey($post->user_id)->decrement('rating_sum', $stars, [
                'rating_count' => DB::raw('rating_count - 1'),
            ]);

            $this->refresh($post);
        });
    }

    // Recalculate the average, the "low" state and the expiry date of one post.
    private function refresh(Post $post): void
    {
        $stats = PostRating::where('post_id', $post->id)->selectRaw('COUNT(*) as c, AVG(rating) as a')->first();
        $count = (int) $stats->c;
        $avg = $count > 0 ? round((float) $stats->a, 2) : null;

        $min = max(1, (int) config('unimates.rating_min_count'));
        $low = $count >= $min && $avg < (float) config('unimates.low_rating_threshold');

        $normalExpiry = $post->created_at->copy()->addMonths((int) config('unimates.post_lifetime_months'));
        $oldExpiry = $post->expires_at;

        $post->ratings_count = $count;
        $post->ratings_avg = $avg;

        if ($low) {
            // Becomes low now: start the short countdown once. Later ratings do not restart it.
            if ($post->low_rated_at === null) {
                $post->low_rated_at = now();
                $post->expires_at = $normalExpiry->min(now()->addDays((int) config('unimates.low_rating_days')));
            }
        } elseif ($post->low_rated_at !== null) {
            // Recovered: back to the normal two-month life.
            $post->low_rated_at = null;
            $post->expires_at = $normalExpiry;
        }

        // A new deletion date means the owner must be warned again.
        if ($oldExpiry?->timestamp !== $post->expires_at?->timestamp) {
            $post->expiry_warning_sent_at = null;
        }

        $post->save();
    }
}