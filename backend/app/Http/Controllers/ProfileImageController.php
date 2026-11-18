<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileImageRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\ImageSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProfileImageController extends Controller
{
    // Add or change the logged-in user's photo.
    public function store(UpdateProfileImageRequest $request, ImageSanitizer $images)
    {
        $user = $request->user();
        $old = $user->profile_image;

        try {
            $path = $images->storeSquare($request->file('image'), 'avatars');
        } catch (RuntimeException) {
            return response()->json([
                'message' => 'The photo could not be processed.',
                'errors' => ['image' => ['That file is not a valid image.']],
            ], 422);
        }

        $user->profile_image = $path;
        $user->save();

        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return new UserResource($user);
    }

    // Remove the logged-in user's photo.
    public function destroy(Request $request)
    {
        $user = $request->user();

        if ($user->profile_image) {
            Storage::disk('local')->delete($user->profile_image);
            $user->profile_image = null;
            $user->save();
        }

        return new UserResource($user);
    }

    // Serve a photo to logged-in users only. Others' photos are shown only for approved accounts.
    public function show(Request $request, User $user)
    {
        $visible = $user->status === 'approved' || $request->user()->id === $user->id;

        abort_unless(
            $visible && $user->profile_image && Storage::disk('local')->exists($user->profile_image),
            404
        );

        return Storage::disk('local')->response($user->profile_image, null, [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}