<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fediverse followers of each edition's account, the stories posted there (once each, so an unpublished one can be
 * withdrawn), and the activities received (kept raw, handled on the queue, once each).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fediverse_followers', function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 8);
            $table->string('actor', 500);
            $table->string('inbox', 500);
            $table->string('shared_inbox', 500)->nullable();
            $table->string('follow_id', 500)->nullable();
            $table->timestamps();
            $table->unique(['locale', 'actor']);
        });

        Schema::create('fediverse_posts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('article_id')->unique();
            $table->string('locale', 8);
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
            $table->index(['locale', 'withdrawn_at', 'id']);
        });

        Schema::create('fediverse_inbox', function (Blueprint $table): void {
            $table->id();
            $table->char('activity_hash', 64)->unique();
            $table->string('locale', 8);
            $table->string('type', 40);
            $table->string('actor', 500);
            $table->jsonb('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fediverse_inbox');
        Schema::dropIfExists('fediverse_posts');
        Schema::dropIfExists('fediverse_followers');
    }
};
