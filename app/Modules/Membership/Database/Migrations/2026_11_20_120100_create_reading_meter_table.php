<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What a signed-in reader has opened this month, for the meter (readers without an account: a signed cookie). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_meter', function (Blueprint $table): void {
            $table->foreignId('reader_id')->constrained()->cascadeOnDelete();
            $table->char('month', 7); // 2026-11
            $table->unsignedBigInteger('article_id');

            $table->primary(['reader_id', 'month', 'article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_meter');
    }
};
