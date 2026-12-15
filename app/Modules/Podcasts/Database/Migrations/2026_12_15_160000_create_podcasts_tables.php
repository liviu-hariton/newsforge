<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Podcast shows and their episodes; the audio is on the private disk until an episode's time. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('podcasts', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title', 200);
            $table->text('description');
            $table->string('author', 200);
            $table->string('owner_email', 254)->nullable();
            $table->string('language', 8);
            $table->string('category', 80);
            $table->boolean('explicit')->default(false);
            $table->string('type', 16)->default('episodic');
            $table->string('cover_path', 300)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('podcast_episodes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('podcast_id')->constrained('podcasts')->cascadeOnDelete();
            $table->uuid('guid')->unique();
            $table->string('title', 200);
            $table->text('description');
            $table->string('audio_path', 300);
            $table->string('audio_mime', 40);
            $table->unsignedBigInteger('audio_bytes');
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedSmallInteger('season')->nullable();
            $table->unsignedSmallInteger('number')->nullable();
            $table->string('episode_type', 16)->default('full');
            $table->boolean('explicit')->default(false);
            $table->unsignedBigInteger('article_id')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['podcast_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('podcast_episodes');
        Schema::dropIfExists('podcasts');
    }
};
