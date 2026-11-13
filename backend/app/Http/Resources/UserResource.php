<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'email'          => $this->email,
            'university'     => $this->university,
            'role'           => $this->role,
            'profile_image'  => $this->profile_image,
            'email_verified' => $this->email_verified_at !== null,
        ];
    }
}