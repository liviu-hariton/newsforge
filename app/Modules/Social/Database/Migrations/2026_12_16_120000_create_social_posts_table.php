<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A story posted to a social account: once per account, with the network's id so it can be taken down again. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_posts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->string('network', 40);
            $table->string('status', 16);
            $table->text('text');
            $table->string('remote_id', 191)->nullable();
            $table->string('remote_url', 500)->nullable();
            $table->string('error', 500)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
            $table->unique(['article_id', 'network']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_posts');
    }
};
