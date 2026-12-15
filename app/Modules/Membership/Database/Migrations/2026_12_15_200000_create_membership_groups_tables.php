<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Group plans: a company, school or library buys access for its people (seats, e-mail domains, IP ranges). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_email', 190)->nullable();
            // Null: as many people as the domains and invitations bring.
            $table->unsignedInteger('seats')->nullable();
            $table->jsonb('email_domains')->default('[]');
            $table->jsonb('ip_ranges')->default('[]');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('membership_group_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('membership_groups')->cascadeOnDelete();
            $table->unsignedBigInteger('reader_id')->index();
            // invite|domain
            $table->string('via', 12);
            $table->timestamp('created_at')->nullable();
            $table->unique(['group_id', 'reader_id']);
        });

        Schema::create('membership_group_invites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('membership_groups')->cascadeOnDelete();
            $table->string('email', 190);
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->unsignedBigInteger('reader_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_group_invites');
        Schema::dropIfExists('membership_group_members');
        Schema::dropIfExists('membership_groups');
    }
};
