<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prompts (PLAN › Reader revenue): the asks at the end of a story (become a
 * member, donate, the newsletter, a free account), shown by rules and capped
 * per browser; impressions, clicks and the memberships and donations that
 * followed, for the report.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prompts', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120); // the newsroom's own label
            $table->string('kind', 12); // membership, donate, newsletter, register
            $table->string('locale', 8)->index();
            $table->string('headline', 160);
            $table->text('text')->nullable();
            $table->string('button', 60);
            $table->unsignedBigInteger('newsletter_list_id')->nullable();
            $table->string('audience', 16)->default('non_members'); // everyone, anonymous, readers, non_members
            $table->jsonb('category_ids')->nullable(); // empty: every section
            $table->unsignedSmallInteger('every_days')->default(3); // at most once every N days per browser
            $table->integer('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->timestampsTz();
        });

        foreach (['memberships', 'donations'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                // The prompt the reader followed here, if any: conversions by prompt.
                $table->unsignedBigInteger('prompt_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        foreach (['memberships', 'donations'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->dropColumn('prompt_id'));
        }

        Schema::dropIfExists('prompts');
    }
};
