<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileImageRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            //  checks the real content type, not just the file name. Size is in KB (2048 = 2 MB).
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=5000,max_height=5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.mimes' => 'The photo must be a JPG, PNG or WebP image.',
            'image.max' => 'The photo must not be larger than 2 MB.',
            'image.dimensions' => 'The photo must be at most 5000 x 5000 pixels.',
        ];
    }
}