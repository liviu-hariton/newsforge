<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** AI translations of stories: one row per draft an editor asked AI to translate, with its progress and its review. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_translations', function (Blueprint $table): void {
            $table->id();
            // The draft being translated, and the story it comes from.
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            // queued|running|done|failed
            $table->string('status', 12)->default('queued');
            $table->string('reason', 40)->nullable();
            $table->string('provider', 48)->nullable();
            $table->string('model', 120)->nullable();
            // The Art. 50 token for the translated fields, used when an editor first saves the draft.
            $table->text('token')->nullable();
            // Segments that came back untranslated (they keep the original text).
            $table->unsignedInteger('missing')->default(0);
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index('article_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_translations');
    }
};
