<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| The media library (PLAN › Newsroom and workflow › Media library): one row per
| image with its newsroom metadata (IPTC caption, credit, copyright, licence
| end), a focal point the crops follow, and whether it is still private
| (embargoed). The file and its sizes are a spatie/medialibrary `media` row.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_folders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->string('name', 120);
            $table->timestampsTz();
        });

        Schema::create('media_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('folder_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200)->nullable();
            $table->jsonb('alt')->nullable();
            $table->jsonb('caption')->nullable();
            $table->string('credit', 200)->nullable();
            $table->string('copyright', 200)->nullable();
            $table->string('source', 200)->nullable();
            $table->date('licence_expires_on')->nullable()->index();
            $table->jsonb('keywords')->nullable();
            $table->jsonb('iptc')->nullable();
            $table->decimal('focal_x', 5, 4)->default(0.5);
            $table->decimal('focal_y', 5, 4)->default(0.5);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('mime_type', 60)->nullable();
            // Embargoed until released: on the private disk, no public URL.
            $table->boolean('is_private')->default(false);
            // AI Act Art. 50: generated or substantially altered images are labelled.
            $table->boolean('is_ai_generated')->default(false);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_items');
        Schema::dropIfExists('media_folders');
    }
};
