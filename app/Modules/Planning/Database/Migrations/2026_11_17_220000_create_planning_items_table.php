<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The planning desk (PLAN › Newsroom and workflow): story ideas, the daily
 * budget and assignments. An item becomes a story when its reporter starts
 * writing; from then on its place on the board follows the story's workflow.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planning_items', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 300);
            $table->text('angle')->nullable();
            $table->unsignedBigInteger('desk_id')->nullable()->index();
            $table->date('day')->nullable()->index();
            $table->timestampTz('due_at')->nullable();
            $table->string('length', 40)->nullable();
            $table->string('format', 16)->default('text');
            $table->string('status', 16)->default('idea')->index();
            $table->string('source', 16)->default('staff');
            $table->foreignId('pitched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('needs_photo')->default(false);
            $table->foreignId('photographer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('photo_note', 300)->nullable();
            $table->foreignId('article_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planning_items');
    }
};
