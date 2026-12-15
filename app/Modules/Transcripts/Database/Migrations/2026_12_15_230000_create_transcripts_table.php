<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Interview transcripts: the audio on the private disk for a while, the text for as long as the reporter keeps it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transcripts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->string('language', 8)->nullable();
            $table->boolean('speakers')->default(false);
            // queued|running|done|failed
            $table->string('status', 12)->default('queued');
            $table->string('reason', 200)->nullable();
            $table->string('audio_path')->nullable();
            $table->string('audio_mime', 60)->nullable();
            $table->unsignedBigInteger('audio_bytes')->default(0);
            $table->string('provider', 48)->nullable();
            $table->string('model', 120)->nullable();
            $table->text('text')->nullable();
            $table->jsonb('segments')->nullable();
            $table->jsonb('speaker_names')->nullable();
            $table->timestamp('audio_deleted_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        DB::statement('CREATE INDEX transcripts_text_trgm ON transcripts USING gin (text gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('transcripts');
    }
};
