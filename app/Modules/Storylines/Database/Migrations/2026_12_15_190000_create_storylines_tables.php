<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Storylines: a developing story told over several stories, with a timeline page. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storylines', function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 8);
            $table->string('title', 160);
            $table->string('slug', 180);
            // Earlier slugs, which answer with a 301 to the current one.
            $table->jsonb('previous_slugs')->default('[]');
            $table->text('summary')->nullable();
            $table->string('status', 12)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['locale', 'slug']);
        });

        Schema::create('storyline_articles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('storyline_id')->constrained('storylines')->cascadeOnDelete();
            $table->unsignedBigInteger('article_id')->index();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['storyline_id', 'article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storyline_articles');
        Schema::dropIfExists('storylines');
    }
};
