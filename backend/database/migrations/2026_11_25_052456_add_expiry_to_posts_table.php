<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->index()->after('longitude');
            $table->timestamp('expiry_warning_sent_at')->nullable()->after('expires_at');
        });

        // Existing posts get a full lifetime counted from today, so demo data is not deleted at once.
        DB::table('posts')->whereNull('expires_at')->update([
            'expires_at' => now()->addMonths((int) config('unimates.post_lifetime_months', 2)),
        ]);
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['expires_at', 'expiry_warning_sent_at']);
        });
    }
};