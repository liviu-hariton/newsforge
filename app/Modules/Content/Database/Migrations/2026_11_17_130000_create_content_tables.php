<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Content (PLAN › Article page and story genres). An article belongs to one
| language edition; its translations share a translation group. The body is
| TipTap JSON, rendered on the server. After publication, a change readers
| should know about is a typed update with a public note (corrections page).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->jsonb('job_title')->nullable();
            $table->jsonb('bio')->nullable();
            $table->jsonb('expertise')->nullable();
            $table->string('email', 190)->nullable();
            $table->unsignedBigInteger('photo_media_id')->nullable();
            $table->jsonb('profiles')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('articles', function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 5)->index();
            $table->uuid('translation_group')->index();
            $table->string('genre', 30)->default('news');
            $table->string('status', 20)->default('draft')->index();
            $table->string('headline', 300);
            $table->string('subheadline', 300)->nullable();
            $table->text('standfirst')->nullable();
            $table->jsonb('body')->nullable();
            $table->text('body_text')->nullable();
            $table->string('slug', 160);
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->unsignedBigInteger('lead_media_id')->nullable()->index();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $table->string('social_title', 120)->nullable();
            $table->string('social_description', 300)->nullable();
            $table->boolean('is_premium')->default(false);
            $table->jsonb('genre_data')->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->unsignedSmallInteger('read_minutes')->default(1);
            $table->timestampTz('published_at')->nullable()->index();
            $table->timestampTz('first_published_at')->nullable();
            $table->timestampTz('content_updated_at')->nullable();
            $table->timestampTz('unpublished_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->index(['status', 'published_at']);
            $table->index(['category_id', 'status', 'published_at']);
        });

        Schema::create('article_author', function (Blueprint $table): void {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['article_id', 'author_id']);
        });

        Schema::create('article_tag', function (Blueprint $table): void {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['article_id', 'tag_id']);
            $table->index('tag_id');
        });

        Schema::create('article_topic', function (Blueprint $table): void {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->primary(['article_id', 'topic_id']);
            $table->index('topic_id');
        });

        Schema::create('article_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->jsonb('snapshot');
            $table->string('summary', 200)->nullable();
            $table->timestampTz('created_at')->index();
        });

        Schema::create('article_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20);
            $table->text('note');
            $table->timestampTz('published_at')->index();
            $table->timestampsTz();
        });

        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->jsonb('title');
            $table->jsonb('slug');
            $table->jsonb('body')->nullable();
            $table->jsonb('seo_title')->nullable();
            $table->jsonb('seo_description')->nullable();
            // Ethics policy, corrections policy, masthead…: linked from the footer and the Organization markup.
            $table->string('trust_role', 40)->nullable()->unique();
            $table->boolean('is_published')->default(false);
            $table->timestampTz('published_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        foreach (['pages', 'article_updates', 'article_revisions', 'article_topic', 'article_tag', 'article_author', 'articles', 'authors'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
