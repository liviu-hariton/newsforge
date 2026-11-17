<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Comments (PLAN › Community and DSA): readers' comments with one level of
 * replies, the newsroom's replies, reactions, featured comments and closed
 * threads; every moderation decision is logged (for the statements of
 * reasons and the yearly transparency report).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('article_id')->index();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->unsignedBigInteger('reader_id')->nullable()->index(); // a reader's comment
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // the newsroom's reply
            $table->string('author_name', 120);
            $table->text('body');
            $table->string('status', 12)->index(); // pending, published, removed
            $table->string('held_for', 20)->nullable(); // why it waits: premoderation, new_reader, suspect_words, offender, reader
            $table->boolean('is_featured')->default(false);
            $table->timestampTz('edited_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();

            $table->index(['article_id', 'status', 'created_at']);
        });

        Schema::create('comment_reactions', function (Blueprint $table): void {
            $table->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('reader_id');
            $table->string('kind', 12); // useful, informative

            $table->primary(['comment_id', 'reader_id', 'kind']);
        });

        Schema::create('comment_threads', function (Blueprint $table): void {
            $table->unsignedBigInteger('article_id')->primary();
            $table->boolean('is_closed')->default(false);
            $table->timestampTz('closed_at')->nullable();
        });

        Schema::create('comment_readers', function (Blueprint $table): void {
            $table->unsignedBigInteger('reader_id')->primary();
            $table->boolean('premoderate')->default(false); // every comment waits for a moderator
            $table->boolean('blocked')->default(false); // may not comment
            $table->text('note')->nullable();
            $table->timestampsTz();
        });

        /*
        | Every decision on a comment (DSA Art. 17 and 24): what, on which ground,
        | by whom, automated or not, and when; the statement of reasons is built
        | from it and the transparency report counts it.
        */
        Schema::create('comment_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comment_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('reader_id')->nullable()->index();
            $table->string('action', 20); // published, removed, restored, held, featured, unfeatured
            $table->string('ground', 12)->nullable(); // terms, illegal
            $table->string('category', 40)->nullable(); // spam, harassment, hate, illegal…
            $table->text('explanation')->nullable(); // the facts, for the statement of reasons
            $table->boolean('automated')->default(false);
            $table->string('source', 12)->default('own'); // own (own initiative), notice (after a report)
            $table->unsignedBigInteger('report_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestampTz('notified_at')->nullable();
            $table->timestampTz('created_at');

            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_decisions');
        Schema::dropIfExists('comment_readers');
        Schema::dropIfExists('comment_threads');
        Schema::dropIfExists('comment_reactions');
        Schema::dropIfExists('comments');
    }
};
