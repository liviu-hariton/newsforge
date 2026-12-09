<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Coverage linked to events (PLAN › Planning desk): an idea or assignment can name the event it covers. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planning_items', function (Blueprint $table): void {
            $table->foreignId('event_id')->nullable()->after('article_id')->constrained('listings')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('planning_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('event_id');
        });
    }
};
