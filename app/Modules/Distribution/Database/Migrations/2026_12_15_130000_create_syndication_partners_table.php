<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Partners who take the newsroom's stories by feed (ninjs, full-text RSS), each with its own key. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('syndication_partners', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            // The key is shown once; only its SHA-256 and first characters are kept.
            $table->char('key_hash', 64)->unique();
            $table->string('key_hint', 12);
            $table->boolean('full_text')->default(false);
            $table->jsonb('category_ids')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('requests')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('syndication_partners');
    }
};
