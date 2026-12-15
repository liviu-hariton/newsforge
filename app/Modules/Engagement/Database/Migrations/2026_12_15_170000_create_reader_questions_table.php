<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Questions readers send the newsroom, which the planning desk can take up. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reader_questions', function (Blueprint $table): void {
            $table->id();
            $table->text('question');
            $table->string('name', 120)->nullable();
            // Only to tell the reader when the answer is out; erased once used or after the retention period.
            $table->string('email', 190)->nullable();
            $table->string('locale', 8);
            $table->unsignedBigInteger('article_id')->nullable()->index();
            $table->unsignedBigInteger('reader_id')->nullable()->index();
            $table->string('status', 16)->default('new');
            $table->unsignedBigInteger('planning_item_id')->nullable();
            $table->unsignedBigInteger('answer_article_id')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reader_questions');
    }
};
