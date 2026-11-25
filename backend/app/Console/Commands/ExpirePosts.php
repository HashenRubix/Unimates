<?php

namespace App\Console\Commands;

use App\Mail\PostExpiringSoon;
use App\Models\Post;
use App\Services\PostRemover;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ExpirePosts extends Command
{
    protected $signature = 'posts:expire {--dry-run : List what would happen, without sending or deleting}';

    protected $description = 'Email owners of posts that expire soon, then delete expired posts';

    public function handle(PostRemover $remover): int
    {
        $dry = (bool) $this->option('dry-run');
        $days = (int) config('unimates.expiry_warning_days');

        // 1) Warnings: expiring within N days, not warned yet, not expired yet.
        $soon = Post::with('user')
            ->whereNull('expiry_warning_sent_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays($days))
            ->get();

        $warned = 0;
        foreach ($soon as $post) {
            $this->line("Warn: post #{$post->id} expires {$post->expires_at}");
            if ($dry) {
                continue;
            }

            try {
                Mail::to($post->user->email)->send(new PostExpiringSoon($post));
                $post->expiry_warning_sent_at = now();
                $post->save();
                $warned++;
            } catch (\Throwable $e) {
                // A mail problem must not stop the run. The next run tries again.
                Log::warning("Expiry warning failed for post {$post->id}: {$e->getMessage()}");
                $this->warn("Could not send the warning for post #{$post->id}.");
            }
        }

        // 2) Deletion: everything past its expiry time.
        $expired = Post::where('expires_at', '<=', now())->get();

        $deleted = 0;
        foreach ($expired as $post) {
            $this->line("Delete: post #{$post->id} expired {$post->expires_at}");
            if ($dry) {
                continue;
            }

            try {
                $remover->remove($post);
                $deleted++;
            } catch (\Throwable $e) {
                Log::error("Expiry delete failed for post {$post->id}: {$e->getMessage()}");
                $this->error("Could not delete post #{$post->id}.");
            }
        }

        $this->info($dry
            ? "Dry run: {$soon->count()} warning(s), {$expired->count()} deletion(s) pending."
            : "Done: {$warned} warning(s) sent, {$deleted} post(s) deleted.");

        return self::SUCCESS;
    }
}