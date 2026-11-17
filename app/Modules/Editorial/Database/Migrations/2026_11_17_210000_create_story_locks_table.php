<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who is editing a story (PLAN › Editorial workflow: locks). One holder per
 * story; the editor page renews it with a heartbeat and a lock without one
 * for two minutes is free again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('story_locks', function (Blueprint $table): void {
            $table->foreignId('article_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('acquired_at');
            $table->timestampTz('heartbeat_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_locks');
    }
};
