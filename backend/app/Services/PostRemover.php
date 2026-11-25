<?php

namespace App\Services;

use App\Models\CommentAttachment;
use App\Models\Post;
use Illuminate\Support\Facades\Storage;

// The one place that deletes a post, used by manual delete and by the scheduled expiry.
class PostRemover
{
    public function remove(Post $post): void
    {
        $paths = $post->images()->pluck('image_path')
            ->merge(CommentAttachment::whereIn('comment_id', $post->comments()->select('id'))->pluck('path'))
            ->all();

        $post->delete(); // rows (images, comments, attachments) go by the foreign-key cascade
        Storage::disk('local')->delete($paths); 
    }
}