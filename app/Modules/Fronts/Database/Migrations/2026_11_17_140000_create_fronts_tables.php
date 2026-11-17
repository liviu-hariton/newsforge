<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Fronts (PLAN › Public site): the home, category, tag and topic pages built
| from ordered slots. A slot shows pinned stories first, then fills itself by
| its rule; a story appears once per front. Plus the breaking-news banner and
| the editable menus, each per language edition.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fronts', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 20);
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('locale', 5);
            $table->timestampsTz();
            $table->unique(['kind', 'target_id', 'locale']);
        });

        Schema::create('front_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('front_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('type', 30);
            $table->string('title', 120)->nullable();
            $table->jsonb('settings')->nullable();
            $table->jsonb('pinned')->nullable();
            $table->timestampsTz();
        });

        Schema::create('breaking_banners', function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 5);
            $table->string('kind', 20)->default('breaking');
            $table->string('text', 200);
            $table->string('url', 500)->nullable();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        Schema::create('menus', function (Blueprint $table): void {
            $table->id();
            $table->string('location', 20);
            $table->string('locale', 5);
            $table->timestampsTz();
            $table->unique(['location', 'locale']);
        });

        Schema::create('menu_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('label', 80);
            // A link to a record (category, tag, topic, page, article) follows its address; or a plain URL.
            $table->string('target_type', 20)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('url', 500)->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        foreach (['menu_items', 'menus', 'breaking_banners', 'front_slots', 'fronts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
