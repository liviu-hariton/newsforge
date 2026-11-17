<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The contacts directory (PLAN › Tips and contacts): sources and experts,
 * linked to stories, sections, tags and topics. Personal data under GDPR:
 * phone, e-mail and other channels are encrypted, every view of them is in
 * the activity log, and a contact can be exported and deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 200);
            $table->string('organisation', 200)->nullable();
            $table->string('role', 200)->nullable();
            $table->text('notes')->nullable();
            $table->text('email')->nullable();
            $table->text('phone')->nullable();
            $table->text('other')->nullable();
            $table->boolean('is_sensitive')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index('name');
        });

        Schema::create('contact_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('linkable_type', 16); // article, category, tag, topic
            $table->unsignedBigInteger('linkable_id');
            $table->timestampTz('created_at');

            $table->unique(['contact_id', 'linkable_type', 'linkable_id']);
            $table->index(['linkable_type', 'linkable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_links');
        Schema::dropIfExists('contacts');
    }
};
