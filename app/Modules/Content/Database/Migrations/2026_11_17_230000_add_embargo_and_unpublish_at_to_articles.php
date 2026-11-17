<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Embargo and scheduled take-down (PLAN › Editorial workflow). An embargoed
 * story is a scheduled one marked as such: it stays out of the site, feeds,
 * sitemaps and search until its time, like every scheduled story, and its
 * images stay private. `unpublish_at` takes a story down by itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->boolean('is_embargo')->default(false);
            $table->timestampTz('unpublish_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn(['is_embargo', 'unpublish_at']);
        });
    }
};
