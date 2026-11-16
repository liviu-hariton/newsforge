<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| The shop's switches and credentials per driver, the conversation log with
| outside services, and every webhook as it arrived.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integrations', function (Blueprint $table): void {
            $table->id();
            $table->string('family', 20);
            $table->string('driver', 40);
            $table->boolean('is_enabled')->default(false);
            $table->boolean('is_default')->default(false);
            $table->boolean('sandbox')->default(false);
            $table->text('credentials')->nullable();
            $table->timestampsTz();
            $table->unique(['family', 'driver']);
        });

        Schema::create('integration_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('family', 20);
            $table->string('driver', 40);
            $table->string('operation', 60);
            $table->string('reference', 120)->nullable()->index();
            $table->jsonb('request')->nullable();
            $table->jsonb('response')->nullable();
            $table->unsignedSmallInteger('status')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('error')->nullable();
            $table->timestampTz('created_at')->index();
        });

        Schema::create('webhook_calls', function (Blueprint $table): void {
            $table->id();
            $table->string('family', 20);
            $table->string('driver', 40);
            $table->jsonb('headers');
            $table->jsonb('query');
            $table->text('body');
            $table->timestampTz('received_at')->index();
            $table->timestampTz('processed_at')->nullable();
            $table->boolean('accepted')->nullable();
            $table->string('reference', 120)->nullable()->index();
            $table->text('message')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_calls');
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('integrations');
    }
};
