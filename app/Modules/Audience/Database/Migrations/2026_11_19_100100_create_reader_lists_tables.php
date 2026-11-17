<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a reader keeps (PLAN › Readers): the reading list, the authors,
 * topics, tags and sections they follow, and the reading history, which
 * stays off until they turn it on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_articles', function (Blueprint $table): void {
            $table->foreignId('reader_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('article_id');
            $table->timestampTz('created_at');

            $table->primary(['reader_id', 'article_id']);
            $table->index('article_id');
        });

        Schema::create('follows', function (Blueprint $table): void {
            $table->foreignId('reader_id')->constrained()->cascadeOnDelete();
            $table->string('followable_type', 16); // author, topic, tag, category
            $table->unsignedBigInteger('followable_id');
            $table->timestampTz('created_at');

            $table->primary(['reader_id', 'followable_type', 'followable_id']);
            $table->index(['followable_type', 'followable_id']);
        });

        Schema::create('reading_history', function (Blueprint $table): void {
            $table->foreignId('reader_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('article_id');
            $table->timestampTz('read_at');

            $table->primary(['reader_id', 'article_id']);
            $table->index(['reader_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_history');
        Schema::dropIfExists('follows');
        Schema::dropIfExists('saved_articles');
    }
};
