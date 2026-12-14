<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A/B tests of two headlines for a story on the fronts: views and clicks per headline. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('headline_tests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('article_id')->index();
            $table->string('headline_a', 300);
            $table->string('headline_b', 300);
            $table->unsignedBigInteger('views_a')->default(0);
            $table->unsignedBigInteger('views_b')->default(0);
            $table->unsignedBigInteger('clicks_a')->default(0);
            $table->unsignedBigInteger('clicks_b')->default(0);
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ended_at')->nullable();
            // Which headline the story kept: a or b.
            $table->char('kept', 1)->nullable();
            $table->timestamps();
        });

        // One running test per story.
        DB::statement('CREATE UNIQUE INDEX headline_tests_running ON headline_tests (article_id) WHERE ended_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('headline_tests');
    }
};
