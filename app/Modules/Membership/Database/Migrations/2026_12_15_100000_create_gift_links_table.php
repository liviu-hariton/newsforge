<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Links a member sends so someone else reads one members-only story in full. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gift_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reader_id')->constrained('readers')->cascadeOnDelete();
            $table->unsignedBigInteger('article_id')->index();
            // Looked up by hash; the token itself is kept encrypted, to show the member their link again.
            $table->char('token_hash', 64)->unique();
            $table->text('token');
            $table->unsignedInteger('opens')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['reader_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_links');
    }
};
