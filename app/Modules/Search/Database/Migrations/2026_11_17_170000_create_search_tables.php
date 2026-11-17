<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The PostgreSQL search index (PLAN › Search: the fallback engine, and the
     * only one a small newsroom needs) and the outbox that keeps every engine
     * in step.
     *
     * article_search: one row per live story; a tsvector in the edition's
     * language (headline above standfirst, bylines and tags, then the text;
     * diacritics folded), the folded headline for typo matches (pg_trgm), and
     * the filters the search page offers.
     */
    public function up(): void
    {
        Schema::create('article_search', function (Blueprint $table): void {
            $table->foreignId('article_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('genre', 32);
            $table->boolean('is_premium');
            $table->timestampTz('published_at');
            $table->string('headline_folded', 400);
            $table->string('checksum', 40);
            $table->timestampTz('indexed_at');

            $table->index(['locale', 'published_at']);
        });

        DB::statement('ALTER TABLE article_search ADD COLUMN document tsvector NOT NULL');
        DB::statement("ALTER TABLE article_search ADD COLUMN category_ids integer[] NOT NULL DEFAULT '{}'");
        DB::statement("ALTER TABLE article_search ADD COLUMN author_ids integer[] NOT NULL DEFAULT '{}'");
        DB::statement('CREATE INDEX article_search_document ON article_search USING GIN (document)');
        DB::statement('CREATE INDEX article_search_headline_trgm ON article_search USING GIN (headline_folded gin_trgm_ops)');
        DB::statement('CREATE INDEX article_search_categories ON article_search USING GIN (category_ids)');
        DB::statement('CREATE INDEX article_search_authors ON article_search USING GIN (author_ids)');

        Schema::create('search_outbox', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('last_error', 255)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            // Microseconds: rounded to the second, a new row would look due a moment in the future.
            $table->timestampTz('available_at', 6)->useCurrent();

            $table->index('available_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_outbox');
        Schema::dropIfExists('article_search');
    }
};
