<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Category;
use App\Models\CommentAttachment;
use App\Models\Post;
use App\Models\PostImage;
use App\Services\ImageSanitizer;
use App\Services\PostRemover;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;


class PostController extends Controller
{
        private const WITH = ['user', 'category', 'images', 'myRating'];

    public function categories()
    {
        return response()->json(['data' => Category::orderBy('id')->get(['id', 'name', 'slug'])]);
    }

        public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:50'],
        ]);

        $query = Post::active()->with(self::WITH)->withCount('comments')->latest()->latest('id');

        if ($slug = $request->query('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }

        // Every word must appear in the title or the description (at most 5 words).
        $words = preg_split('/\s+/', trim((string) $request->query('search', '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach (array_slice($words, 0, 5) as $word) {
            // Escape the LIKE wildcards, so "%" and "_" are searched as plain characters.
            $like = '%' . addcslashes($word, '\\%_') . '%';
            $query->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)->orWhere('description', 'like', $like);
            });
        }

        return PostResource::collection($query->paginate(10)->withQueryString());
    }

    public function show(Post $post)
    {
            abort_if($post->expires_at?->isPast(), 404); // expired posts are gone, even before the hourly cleanup
        return new PostResource($post->load(self::WITH)->loadCount('comments'));
    }

    public function store(StorePostRequest $request, ImageSanitizer $images)
    {
        $data = $request->validated();
        $stored = [];

        try {
            $post = DB::transaction(function () use ($request, $data, $images, &$stored) {
                $post = new Post($this->fields($data));
                $post->user_id = $request->user()->id; // from the session, never from the client
                $post->expires_at = now()->addMonths((int) config('unimates.post_lifetime_months')); // set by the server only
                $post->save();

                foreach ($request->file('images', []) as $i => $file) {
                    $path = $images->storeFit($file, 'posts');
                    $stored[] = $path;
                    $post->images()->create(['image_path' => $path, 'sort_order' => $i]);
                }

                return $post;
            });
        } catch (RuntimeException) {
            Storage::disk('local')->delete($stored);

            return $this->badImage();
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }

        return (new PostResource($post->load(self::WITH)))->response()->setStatusCode(201);
    }

    public function update(UpdatePostRequest $request, Post $post, ImageSanitizer $images)
    {
        $data = $request->validated();
        $newFiles = $request->file('images', []);

        
        $toRemove = $post->images()->whereIn('id', $data['remove_image_ids'] ?? [])->get();

        if ($post->images()->count() - $toRemove->count() + count($newFiles) > 4) {
            return response()->json([
                'message' => 'A post can have at most 4 images.',
                'errors' => ['images' => ['A post can have at most 4 images.']],
            ], 422);
        }

        $stored = [];

        try {
            DB::transaction(function () use ($post, $data, $newFiles, $toRemove, $images, &$stored) {
                $post->update($this->fields($data));

                $next = (int) $post->images()->max('sort_order') + 1;
                foreach ($newFiles as $i => $file) {
                    $path = $images->storeFit($file, 'posts');
                    $stored[] = $path;
                    $post->images()->create(['image_path' => $path, 'sort_order' => $next + $i]);
                }

                PostImage::whereIn('id', $toRemove->pluck('id'))->delete();
            });
        } catch (RuntimeException) {
            Storage::disk('local')->delete($stored);

            return $this->badImage();
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }

        // Delete the old files only after the database change succeeded.
        Storage::disk('local')->delete($toRemove->pluck('image_path')->all());

        return new PostResource($post->fresh(self::WITH));
    }

            public function destroy(Post $post, PostRemover $remover)
    {
        Gate::authorize('delete', $post);

        $remover->remove($post);

        return response()->noContent();
    }
    
    // Serve a post image to logged-in users only.
    public function image(PostImage $image)
    {
        abort_unless(Storage::disk('local')->exists($image->image_path), 404);

        return Storage::disk('local')->response($image->image_path, null, [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    // The map name and link only together with coordinates.
    private function fields(array $data): array
    {
        $fields = Arr::only($data, [
            'category_id', 'title', 'description',
            'location_name', 'location_url', 'latitude', 'longitude',
        ]);

        if (($fields['latitude'] ?? null) === null) {
            $fields['latitude'] = $fields['longitude'] = null;
            $fields['location_name'] = $fields['location_url'] = null;
        }

        return $fields;
    }

    private function badImage()
    {
        return response()->json([
            'message' => 'An image could not be processed.',
            'errors' => ['images' => ['One of the files is not a valid image.']],
        ], 422);
    }
}