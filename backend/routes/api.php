<?php

use App\Http\Controllers\Admin\StudentVerificationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DomainCheckController;
use App\Http\Controllers\ProfileImageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\PostRatingController;

// Public: proves the API is alive.
Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'app'    => 'UniMates API',
]));

// Public, rate limited.
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::get('/domain-check', DomainCheckController::class)->middleware('throttle:30,1');

// Email verification. the signed link itself is the proof.

Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');
Route::post('/email/resend', [EmailVerificationController::class, 'resend'])->middleware('throttle:resend');

// Only for logged-in users.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn (Request $request) => new UserResource($request->user()));

    // Only for logged-in ADMINS.
    Route::prefix('admin')->middleware('admin')->group(function () {
        Route::get('/verifications', [StudentVerificationController::class, 'index']);
        Route::get('/verifications/{verification}/document', [StudentVerificationController::class, 'document']);
        Route::post('/verifications/{verification}/approve', [StudentVerificationController::class, 'approve']);
        Route::post('/verifications/{verification}/reject', [StudentVerificationController::class, 'reject']);
    });
});

// Profile photo (logged-in users only).
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/profile/image', [ProfileImageController::class, 'store'])->middleware('throttle:20,1');
    Route::delete('/profile/image', [ProfileImageController::class, 'destroy']);
    Route::get('/users/{user}/avatar', [ProfileImageController::class, 'show']);
});

// Posts (logged-in users only).
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/categories', [PostController::class, 'categories']);
    Route::get('/posts', [PostController::class, 'index']);
    Route::get('/posts/{post}', [PostController::class, 'show']);
    Route::post('/posts', [PostController::class, 'store'])->middleware('throttle:20,1');
    Route::post('/posts/{post}', [PostController::class, 'update'])->middleware('throttle:20,1');
    Route::delete('/posts/{post}', [PostController::class, 'destroy']);
    Route::get('/post-images/{image}', [PostController::class, 'image']);
});

// Comments (logged-in users only).
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/posts/{post}/comments', [CommentController::class, 'index']);
    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->middleware('throttle:comments');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);
    Route::get('/attachments/{attachment}', [CommentController::class, 'attachment']);
});

// Post validity ratings (logged-in users only).
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/posts/{post}/rating', [PostRatingController::class, 'store'])->middleware('throttle:ratings');
    Route::delete('/posts/{post}/rating', [PostRatingController::class, 'destroy'])->middleware('throttle:ratings');
});