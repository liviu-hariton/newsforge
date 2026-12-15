<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Photos and videos readers send the newsroom, with the rights they grant. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reader_id')->index();
            $table->string('locale', 8);
            $table->string('title', 200);
            $table->text('description');
            $table->string('place', 200)->nullable();
            $table->date('taken_on')->nullable();
            $table->string('credit_name', 120)->nullable();
            // The licence text version the reader agreed to, and when.
            $table->string('licence', 40);
            $table->timestamp('rights_confirmed_at');
            $table->boolean('people_consent')->nullable();
            $table->string('status', 16)->default('new');
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('submission_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->string('path', 300);
            $table->string('original_name', 200);
            $table->string('mime', 60);
            $table->unsignedBigInteger('bytes');
            $table->jsonb('meta')->nullable();
            $table->unsignedBigInteger('media_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_files');
        Schema::dropIfExists('submissions');
    }
};
