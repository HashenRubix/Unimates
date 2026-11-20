<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $me = $request->user();

        return [
            'id' => $this->id,
            'body' => $this->body,
            'created_at' => $this->created_at?->toIso8601String(),
            'author' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'university' => $this->user->university,
                'profile_image' => $this->user->profile_image,
            ],
            'attachments' => $this->attachments->map(fn ($a) => [
                'id' => $a->id,
                'kind' => $a->kind,
                'name' => $a->original_name,
                'size' => $a->size,
                'url' => "/api/attachments/{$a->id}",
            ]),
            'is_author' => $me?->id === $this->user_id,
            // Only a hint for the UI. The server re-checks on every request.
            'can_delete' => $me && (
                $me->id === $this->user_id
                || $me->id === $this->post->user_id
                || $me->role === 'admin'
            ),
        ];
    }
}