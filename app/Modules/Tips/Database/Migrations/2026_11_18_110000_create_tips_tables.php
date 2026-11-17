<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Confidential tips (PLAN › Tips and contacts). Text and contact details are
 * stored encrypted; no IP address or user agent is kept anywhere; files are
 * encrypted on the private disk. Everything is deleted after the retention
 * period.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tips', function (Blueprint $table): void {
            $table->id();
            $table->text('message');
            $table->text('name')->nullable();
            $table->text('contact')->nullable();
            $table->string('locale', 8);
            $table->string('status', 16)->default('new')->index();
            $table->timestampsTz();
        });

        Schema::create('tip_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tip_id')->constrained()->cascadeOnDelete();
            $table->string('path', 200);
            $table->text('name');
            $table->string('mime', 120);
            $table->unsignedInteger('size');
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tip_files');
        Schema::dropIfExists('tips');
    }
};
