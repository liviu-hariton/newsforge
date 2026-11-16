<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| The slug registry (PLAN › URL design): one row per public path and edition.
| A path has one owner; a changed slug leaves its old row behind with
| is_current = false, so the old address answers with a 301 to the new one.
|
| Categories form an ltree of ids ("3.17.42"); tags and topics are flat. Their
| texts are translatable (jsonb per locale).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slugs', function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 5);
            $table->string('sluggable_type', 30);
            $table->unsignedBigInteger('sluggable_id');
            $table->boolean('is_current')->default(true);
            $table->timestampsTz();
            $table->index(['sluggable_type', 'sluggable_id']);
        });
        DB::statement('ALTER TABLE slugs ADD COLUMN path citext NOT NULL');
        DB::statement('CREATE UNIQUE INDEX slugs_locale_path_unique ON slugs (locale, path)');
        DB::statement('CREATE UNIQUE INDEX slugs_current_unique ON slugs (sluggable_type, sluggable_id, locale) WHERE is_current');

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->jsonb('name');
            $table->jsonb('slug');
            $table->jsonb('description')->nullable();
            $table->jsonb('seo_title')->nullable();
            $table->jsonb('seo_description')->nullable();
            $table->integer('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });
        DB::statement('ALTER TABLE categories ADD COLUMN path ltree NOT NULL');
        DB::statement('CREATE INDEX categories_path_gist ON categories USING GIST (path)');

        Schema::create('tags', function (Blueprint $table): void {
            $table->id();
            $table->jsonb('name');
            $table->jsonb('slug');
            $table->jsonb('description')->nullable();
            $table->jsonb('seo_title')->nullable();
            $table->jsonb('seo_description')->nullable();
            $table->timestampsTz();
        });
        DB::statement('CREATE INDEX tags_name_trgm ON tags USING GIN ((name::text) gin_trgm_ops)');

        Schema::create('topics', function (Blueprint $table): void {
            $table->id();
            $table->jsonb('title');
            $table->jsonb('slug');
            $table->jsonb('description')->nullable();
            $table->jsonb('seo_title')->nullable();
            $table->jsonb('seo_description')->nullable();
            // A series runs in order (episodes, parts); a topic collects a running story.
            $table->boolean('is_series')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topics');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('slugs');
    }
};
