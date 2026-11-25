<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $me = $request->user();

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
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            // Only a hint for the UI. The server re-checks on every request.
            'is_owner' => $me?->id === $this->user_id,
            'can_delete' => $me && ($me->id === $this->user_id || $me->role === 'admin'),
        ];
    }
}