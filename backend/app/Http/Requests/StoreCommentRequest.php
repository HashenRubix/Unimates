<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class StoreCommentRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        return $this->user()?->status === 'approved';
    }

    public function rules(): array
    {
        return [
            // Text or at least one attachment.
            'body' => ['nullable', 'string', 'max:2000', 'required_without:attachments'],
            'attachments' => ['sometimes', 'array', 'max:3'],
            // "mimes" checks the real content type, not the file name. Size is in KB (5120 = 5 MB).
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,ppt,pptx,xls,xlsx,txt', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required_without' => 'Write a comment or attach a file.',
            'body.max' => 'A comment can be at most 2000 characters.',
            'attachments.max' => 'You can attach at most 3 files.',
            'attachments.*.mimes' => 'Allowed files: JPG, PNG, WebP, PDF, Word, PowerPoint, Excel and text files.',
            'attachments.*.max' => 'Each file must not be larger than 5 MB.',
        ];
    }

    
    
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $files = $this->file('attachments');
                $files = is_array($files) ? $files : [];

                foreach ($files as $i => $file) {
                    if (! $file instanceof UploadedFile || ! $file->isValid()) {
                        continue;
                    }
                    if (str_starts_with((string) $file->getMimeType(), 'image/')) {
                        $size = @getimagesize($file->getRealPath());
                        if (! $size || $size[0] > 4000 || $size[1] > 4000) {
                            $validator->errors()->add("attachments.$i", 'Images must be at most 4000 x 4000 pixels.');
                        }
                    }
                }
            },
        ];
    }
}