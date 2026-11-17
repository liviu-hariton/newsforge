<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Polls embedded in stories: single or multiple choice, one vote per reader
 * account, results after voting or only once the poll closes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table): void {
            $table->id();
            $table->string('question', 300);
            $table->string('locale', 8)->default('ro');
            $table->boolean('multiple')->default(false);
            $table->unsignedSmallInteger('max_choices')->nullable();
            $table->string('results', 12)->default('after_vote'); // after_vote, at_close
            $table->timestampTz('closes_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestampsTz();
        });

        Schema::create('poll_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->string('label', 200);
            $table->unsignedSmallInteger('position')->default(0);
            $table->unsignedInteger('votes')->default(0);
        });

        Schema::create('poll_votes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('option_id')->constrained('poll_options')->cascadeOnDelete();
            $table->unsignedBigInteger('reader_id')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['poll_id', 'option_id', 'reader_id']);
            $table->index(['poll_id', 'reader_id']);
        });

        // Who has voted, once per poll: the lock a second vote collides with.
        Schema::create('poll_voters', function (Blueprint $table): void {
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('reader_id');
            $table->timestampTz('created_at')->useCurrent();
            $table->primary(['poll_id', 'reader_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_voters');
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('poll_options');
        Schema::dropIfExists('polls');
    }
};
