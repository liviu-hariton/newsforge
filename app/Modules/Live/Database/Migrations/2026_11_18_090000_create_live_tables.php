<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Live coverage (PLAN › Live coverage): a story that carries a stream of
 * short posts while an event unfolds. The story stays in Content; its
 * coverage (summary, start and end) and posts live here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_coverages', function (Blueprint $table): void {
            $table->foreignId('article_id')->primary()->constrained()->cascadeOnDelete();
            $table->text('summary')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('ended_at')->nullable();
            $table->string('wrapup_url', 500)->nullable();
            $table->timestampsTz();
        });

        Schema::create('live_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('byline', 160)->nullable();
            $table->string('headline', 200)->nullable();
            $table->text('body');
            $table->string('flag', 16)->nullable(); // important, correction, official
            $table->boolean('is_key')->default(false);
            $table->boolean('is_pinned')->default(false);
            $table->timestampTz('published_at');
            $table->timestampTz('edited_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['article_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_posts');
        Schema::dropIfExists('live_coverages');
    }
};
