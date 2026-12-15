<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Browsers that asked for alerts: the push service's address and keys, the edition, and what they asked for. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->char('endpoint_hash', 64)->unique();
            $table->text('endpoint');
            $table->string('p256dh', 200);
            $table->string('auth', 100);
            $table->unsignedBigInteger('reader_id')->nullable()->index();
            $table->string('locale', 8);
            $table->boolean('breaking')->default(true);
            $table->boolean('follows')->default(false);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
            $table->index(['locale', 'breaking']);
        });

        Schema::create('push_story_alerts', function (Blueprint $table): void {
            $table->unsignedBigInteger('article_id')->primary();
            $table->unsignedInteger('sent')->default(0);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_story_alerts');
        Schema::dropIfExists('push_subscriptions');
    }
};
