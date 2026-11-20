<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\CommentAttachment;
use App\Models\Post;
use App\Services\ImageSanitizer;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class CommentController extends Controller
{
    private const WITH = ['user', 'attachments', 'post:id,user_id'];

    
    public function index(Post $post)
    {
        $comments = $post->comments()
            ->with(self::WITH)
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(20);

        return CommentResource::collection($comments);
    }

    public function store(StoreCommentRequest $request, Post $post, ImageSanitizer $images)
    {
        $stored = [];

        try {
            $comment = DB::transaction(function () use ($request, $post, $images, &$stored) {
                $comment = new Comment(['body' => $request->validated('body')]);
                $comment->user_id = $request->user()->id; 
                $comment->post_id = $post->id;            
                $comment->save();

                foreach ($request->file('attachments', []) as $file) {
                    $comment->attachments()->create($this->storeAttachment($file, $images, $stored));
                }

                return $comment;
            });
        } catch (RuntimeException) {
            Storage::disk('local')->delete($stored);

            return response()->json([
                'message' => 'An attachment could not be processed.',
                'errors' => ['attachments' => ['One of the files could not be processed.']],
            ], 422);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }

        return (new CommentResource($comment->load(self::WITH)))->response()->setStatusCode(201);
    }

    public function destroy(Comment $comment)
    {
        Gate::authorize('delete', $comment);

        $paths = $comment->attachments()->pluck('path')->all();
        $comment->delete(); // the attachment rows go by the foreign-key cascade
        Storage::disk('local')->delete($paths); // the files go by code

        return response()->noContent();
    }

    // Serve an attachment to logged-in, approved users only.
    public function attachment(Request $request, CommentAttachment $attachment)
    {
        abort_unless($request->user()->status === 'approved', 403);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->path), 404);

        if ($attachment->kind === 'image') {
            return $disk->response($attachment->path, null, [
                'Content-Type' => 'image/webp',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=86400',
            ]);
        }

        // Documents are never shown in the browser: always a forced download.
        return $disk->download($attachment->path, $this->downloadName($attachment), [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    // Returns the data for the attachment row and records the stored path in $stored.
    private function storeAttachment(UploadedFile $file, ImageSanitizer $images, array &$stored): array
    {
        $name = $this->cleanName($file->getClientOriginalName());

        if (str_starts_with((string) $file->getMimeType(), 'image/')) {
            $path = $images->storeFit($file, 'comments'); // re-encoded WebP, no EXIF
            $stored[] = $path;

            return [
                'path' => $path,
                'original_name' => $name,
                'mime_type' => 'image/webp',
                'size' => Storage::disk('local')->size($path),
                'kind' => 'image',
            ];
        }

        
        $ext = $file->guessExtension() ?: 'bin';
        $path = $file->storeAs('comments', Str::random(40) . '.' . $ext, 'local');

        if ($path === false) {
            throw new RuntimeException('Could not store the file.');
        }
        $stored[] = $path;

        return [
            'path' => $path,
            'original_name' => $name,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
            'kind' => 'file',
        ];
    }

    
    private function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F"]/u', '', $name) ?? '';
        $name = mb_substr(trim($name), 0, 150);

        return $name !== '' ? $name : 'file';
    }

    private function downloadName(CommentAttachment $attachment): string
    {
        $name = trim(str_replace(['"', '\\', '/'], '', $attachment->original_name), '. ');

        return $name !== '' ? $name : 'attachment';
    }
}