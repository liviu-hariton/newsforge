<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reader groups (PLAN › Readers: members, partners, schools): access rules
 * name them. A reader is in a group by hand, or by a confirmed address at the
 * group's e-mail domain (a school's or a company's).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reader_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('email_domain', 190)->nullable()->index();
            $table->timestampsTz();
        });

        Schema::create('reader_group_members', function (Blueprint $table): void {
            $table->foreignId('reader_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reader_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('created_at');

            $table->primary(['reader_group_id', 'reader_id']);
            $table->index('reader_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reader_group_members');
        Schema::dropIfExists('reader_groups');
    }
};
