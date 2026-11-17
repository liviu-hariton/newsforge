<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reader accounts (PLAN › Readers): their own table and guard, never staff.
 * A password is optional: a reader may only ever sign in by e-mail link or
 * with Google, Facebook or X.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readers', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 190)->unique();
            $table->string('password')->nullable();
            $table->string('name', 120);
            $table->string('locale', 8)->default('ro');
            $table->jsonb('preferences')->nullable();
            $table->boolean('history_enabled')->default(false);
            $table->timestampTz('email_verified_at')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampTz('banned_at')->nullable();
            $table->rememberToken();
            $table->timestampsTz();
        });

        Schema::create('reader_password_reset_tokens', function (Blueprint $table): void {
            $table->string('email', 190)->primary();
            $table->string('token');
            $table->timestampTz('created_at')->nullable();
        });

        Schema::create('reader_identities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reader_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32);
            $table->string('provider_id', 191);
            $table->timestampsTz();

            $table->unique(['provider', 'provider_id']);
            $table->unique(['reader_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reader_identities');
        Schema::dropIfExists('reader_password_reset_tokens');
        Schema::dropIfExists('readers');
    }
};
