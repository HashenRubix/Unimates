<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        return $this->user()?->status === 'approved';
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'location_name' => ['nullable', 'string', 'max:150'],
            'location_url' => ['nullable', 'url:https', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'images' => ['sometimes', 'array', 'max:4'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ];
    }

    public function messages(): array
    {
        return [
            'images.max' => 'You can attach at most 4 images.',
            'images.*.mimes' => 'Each image must be a JPG, PNG or WebP file.',
            'images.*.max' => 'Each image must not be larger than 2 MB.',
            'images.*.dimensions' => 'Each image must be at most 4000 x 4000 pixels.',
            'location_url.url' => 'The link must be a valid https:// address.',
        ];
    }
}