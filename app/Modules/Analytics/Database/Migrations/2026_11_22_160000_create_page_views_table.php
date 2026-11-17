<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Page counts: one row per story and day, nothing about who read it (no
 * cookie, address or browser kept), so no consent is needed for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table): void {
            $table->unsignedBigInteger('article_id');
            $table->date('day');
            $table->string('locale', 8);
            $table->unsignedInteger('views')->default(0);
            $table->primary(['article_id', 'day']);
            $table->index(['locale', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
