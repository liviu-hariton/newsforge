<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The legal archive: a story taken down for a legal reason keeps a frozen
 * copy of what was published, for legal review, and stays locked until the
 * takedown is lifted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_takedowns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->restrictOnDelete();
            $table->string('reason', 32);
            $table->string('reference', 200)->nullable();
            $table->text('note')->nullable();
            $table->boolean('public_notice')->default(true);
            $table->jsonb('snapshot');
            $table->string('url', 2048)->nullable();
            $table->foreignId('taken_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('lifted_at')->nullable();
            $table->foreignId('lifted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('lift_note')->nullable();
            $table->timestamps();
            $table->index(['article_id', 'lifted_at']);
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->timestamp('legal_hold_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn('legal_hold_at');
        });
        Schema::dropIfExists('legal_takedowns');
    }
};
