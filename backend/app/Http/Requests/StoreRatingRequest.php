<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRatingRequest extends FormRequest
{
    // Approved users only, and never on their own post.
    public function authorize(): bool
    {
        $user = $this->user();
        $post = $this->route('post');

        return $user?->status === 'approved' && $post && $user->id !== $post->user_id;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Choose 1 to 5 stars.',
            'rating.integer' => 'Choose 1 to 5 stars.',
            'rating.between' => 'Choose 1 to 5 stars.',
        ];
    }
}