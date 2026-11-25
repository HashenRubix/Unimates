<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRatingRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\PostRatingService;
use Illuminate\Http\Request;

class PostRatingController extends Controller
{
    private const WITH = ['user', 'category', 'images', 'myRating'];

    // Add or change my rating (POST, like the other routes with a body).
    public function store(StoreRatingRequest $request, Post $post, PostRatingService $ratings)
    {
        abort_if($post->expires_at?->isPast(), 404); // an expired post is gone

        $ratings->rate($post, $request->user(), (int) $request->validated('rating'));

        return new PostResource($post->fresh(self::WITH)->loadCount('comments'));
    }

    // Withdraw my rating.
    public function destroy(Request $request, Post $post, PostRatingService $ratings)
    {
        abort_if($post->expires_at?->isPast(), 404);
        abort_unless($request->user()->status === 'approved', 403);

        $ratings->unrate($post, $request->user());

        return new PostResource($post->fresh(self::WITH)->loadCount('comments'));
    }
}