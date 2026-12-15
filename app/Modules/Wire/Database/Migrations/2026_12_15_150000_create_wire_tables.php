<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Wire and partner feeds, and the items read from them, to rewrite from. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wire_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('format', 16);
            $table->string('url', 2048)->nullable();
            // An Authorization header value for feeds behind a key, stored encrypted.
            $table->text('auth_header')->nullable();
            $table->unsignedSmallInteger('interval_minutes')->default(15);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_polled_at')->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->string('last_error', 300)->nullable();
            $table->timestamps();
        });

        Schema::create('wire_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('source_id')->constrained('wire_sources')->cascadeOnDelete();
            $table->string('guid', 500);
            $table->string('headline', 300);
            $table->text('summary')->nullable();
            $table->text('text');
            $table->string('byline', 200)->nullable();
            $table->string('url', 2048)->nullable();
            $table->string('language', 8)->nullable();
            $table->jsonb('subjects')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('status', 16)->default('new');
            $table->unsignedBigInteger('article_id')->nullable()->index();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['source_id', 'guid']);
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wire_items');
        Schema::dropIfExists('wire_sources');
    }
};
