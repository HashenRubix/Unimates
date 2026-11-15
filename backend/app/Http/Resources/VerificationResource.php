<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Shown ONLY to admins, so it may include the student's email.
class VerificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'status'       => $this->status,
            'submitted_at' => $this->created_at,
            'reviewed_at'  => $this->reviewed_at,
            'review_note'  => $this->review_note,
            'has_document' => $this->document_path !== null && $this->document_deleted_at === null,
            'user' => [
                'id'             => $this->user->id,
                'name'           => $this->user->name,
                'email'          => $this->user->email,
                'university'     => $this->user->university,
                'email_verified' => $this->user->email_verified_at !== null,
                'account_status' => $this->user->status,
            ],
        ];
    }
}