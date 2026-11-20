<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentAttachment extends Model
{
    public $timestamps = false;

    protected $fillable = ['path', 'original_name', 'mime_type', 'size', 'kind'];

    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }
}