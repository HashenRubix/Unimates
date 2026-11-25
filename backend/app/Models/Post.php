<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Post extends Model
{
    // user_id, expires_at, the warning time and every rating field are NOT here:
    // the server sets them, never the client.
    protected $fillable = [
        'category_id', 'title', 'description',
        'location_name', 'location_url', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'expires_at' => 'datetime',
            'expiry_warning_sent_at' => 'datetime',
            'ratings_avg' => 'float',
            'low_rated_at' => 'datetime',
        ];
    }

    // Posts that have not expired yet.
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PostImage::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(PostRating::class);
    }

    // The logged-in user's own rating of this post (used to show "your rating").
    public function myRating(): HasOne
    {
        return $this->hasOne(PostRating::class)->where('user_id', auth()->id());
    }
}