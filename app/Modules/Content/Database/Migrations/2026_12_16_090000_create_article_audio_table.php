<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Listen to this story": the spoken version of each published story, made from its current text. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_audio', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->unique()->constrained('articles')->cascadeOnDelete();
            // The narrated text's hash: the audio plays only while the story still reads the same.
            $table->char('text_hash', 64)->nullable();
            // queued|running|done|failed
            $table->string('status', 12)->default('queued');
            $table->string('reason', 40)->nullable();
            $table->string('path')->nullable();
            $table->string('mime', 40)->nullable();
            $table->unsignedBigInteger('bytes')->default(0);
            $table->unsignedInteger('chars')->default(0);
            $table->string('provider', 48)->nullable();
            $table->string('model', 120)->nullable();
            $table->string('voice', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_audio');
    }
};
