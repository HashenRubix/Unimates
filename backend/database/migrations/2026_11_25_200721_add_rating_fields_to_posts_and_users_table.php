<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->unsignedInteger('ratings_count')->default(0)->after('expiry_warning_sent_at');
            $table->decimal('ratings_avg', 3, 2)->nullable()->after('ratings_count');
            $table->timestamp('low_rated_at')->nullable()->index()->after('ratings_avg');
        });

        // Running totals of the stars an author has received. Never reduced when a post is deleted.
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('rating_sum')->default(0);
            $table->unsignedInteger('rating_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['rating_sum', 'rating_count']);
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['ratings_count', 'ratings_avg', 'low_rated_at']);
        });
    }
};