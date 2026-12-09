<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every model call, metadata only (PLAN › AI features): never the prompt or the answer. Budgets count from it.
        Schema::create('ai_calls', function (Blueprint $table): void {
            $table->id();
            $table->string('feature', 48);
            $table->string('provider', 48)->nullable();
            $table->string('model', 120)->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            // Millionths of the price table's currency.
            $table->unsignedBigInteger('cost')->nullable();
            $table->unsignedInteger('milliseconds')->default(0);
            $table->string('outcome', 12);
            $table->string('reason', 32)->nullable();
            $table->boolean('bench')->default(false);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['feature', 'created_at']);
        });

        // AI Act Art. 50(4): which field AI helped write, with what, and who reviewed it.
        Schema::create('ai_assists', function (Blueprint $table): void {
            $table->id();
            $table->string('subject_type', 48);
            $table->unsignedBigInteger('subject_id');
            $table->string('field', 64);
            $table->string('feature', 48);
            $table->string('provider', 48);
            $table->string('model', 120);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id', 'field']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_assists');
        Schema::dropIfExists('ai_calls');
    }
};
