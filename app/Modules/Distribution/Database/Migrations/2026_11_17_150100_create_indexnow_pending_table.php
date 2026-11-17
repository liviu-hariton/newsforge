<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Addresses waiting to be sent to IndexNow (published, changed, moved or gone). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indexnow_pending', function (Blueprint $table): void {
            $table->id();
            $table->string('url', 1000)->unique();
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indexnow_pending');
    }
};
