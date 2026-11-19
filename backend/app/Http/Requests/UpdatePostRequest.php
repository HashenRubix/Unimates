<?php

namespace App\Http\Requests;

class UpdatePostRequest extends StorePostRequest
{
    // Only the owner may edit (the policy decides).
    public function authorize(): bool
    {
        return parent::authorize() && $this->user()->can('update', $this->route('post'));
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'remove_image_ids' => ['sometimes', 'array', 'max:4'],
            'remove_image_ids.*' => ['integer'],
        ]);
    }
}