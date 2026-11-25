<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $me = $request->user();
        $min = max(1, (int) config('unimates.rating_min_count'));

        // The server decides the label, so every client shows the same thing.
        $status = match (true) {
            $this->low_rated_at !== null => 'unreliable',
            (int) $this->ratings_count < $min => 'unrated',
            (float) $this->ratings_avg >= (float) config('unimates.accurate_threshold') => 'accurate',
            default => 'mixed',
        };

        $authorCount = (int) $this->user->rating_count;

        return [
            'id' => $this->id,
            'comments_count' => $this->comments_count ?? $this->comments()->count(),
            'title' => $this->title,
            'description' => $this->description,
            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ],
            'location' => $this->latitude === null ? null : [
                'name' => $this->location_name,
                'url' => $this->location_url,
                'lat' => $this->latitude,
                'lng' => $this->longitude,
            ],
            'images' => $this->images->sortBy('sort_order')->values()->map(fn ($i) => [
                'id' => $i->id,
                'url' => "/api/post-images/{$i->id}",
            ]),
            'author' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'university' => $this->user->university,
                'profile_image' => $this->user->profile_image,
                // Overall trust across all of this author's posts (kept even after posts are deleted).
                'trust' => [
                    'average' => $authorCount >= $min ? round($this->user->rating_sum / $authorCount, 1) : null,
                    'count' => $authorCount,
                ],
            ],
            'rating' => [
                'average' => $this->ratings_avg,
                'count' => (int) $this->ratings_count,
                'status' => $status, // unrated | accurate | mixed | unreliable
                'my_rating' => $this->relationLoaded('myRating') ? $this->myRating?->rating : null,
                // Only a hint for the UI. The server re-checks on every request.
                'can_rate' => $me && $me->status === 'approved' && $me->id !== $this->user_id,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'is_owner' => $me?->id === $this->user_id,
            'can_delete' => $me && ($me->id === $this->user_id || $me->role === 'admin'),
        ];
    }
}