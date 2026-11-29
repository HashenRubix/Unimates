<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// Small helpers so each test builds its own data (no seeders, no factories).
trait MakesData
{
    protected function makeUser(string $role = 'student', string $status = 'approved'): User
    {
        return User::forceCreate([
            'name' => 'Test User',
            'email' => Str::lower(Str::random(12)) . '@student.test',
            'password' => 'Password-12345',
            'university' => 'Demo University',
            'role' => $role,
            'status' => $status,
            'email_verified_at' => now(),
        ]);
    }

    protected function makeCategory(string $slug = 'boarding'): Category
    {
        $row = ['name' => ucfirst($slug), 'slug' => $slug];

        if (Schema::hasColumn('categories', 'created_at') && Schema::hasColumn('categories', 'updated_at')) {
            $row['created_at'] = $row['updated_at'] = now();
        }

        return Category::findOrFail(DB::table('categories')->insertGetId($row));
    }

    protected function makePost(User $owner, Category $category, array $attributes = []): Post
    {
        $post = new Post([
            'category_id' => $category->id,
            'title' => $attributes['title'] ?? 'Test post',
            'description' => $attributes['description'] ?? 'A test description',
        ]);
        $post->user_id = $owner->id;
        $post->expires_at = $attributes['expires_at'] ?? now()->addMonths(2);
        $post->save();

        return $post;
    }

    protected function makeComment(Post $post, User $author, string $body = 'A comment'): Comment
    {
        $comment = new Comment(['body' => $body]);
        $comment->user_id = $author->id;
        $comment->post_id = $post->id;
        $comment->save();

        return $comment;
    }
}