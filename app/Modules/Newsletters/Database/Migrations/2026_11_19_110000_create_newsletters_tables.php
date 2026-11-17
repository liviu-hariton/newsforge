<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Newsletters (PLAN › Newsletters): lists per edition, subscriptions with
 * double opt-in and the consent behind them, issues and their deliveries
 * (one row per recipient, so a send that stops halfway resumes without
 * sending anyone the same issue twice).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_lists', function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 8)->index();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->string('cadence', 160)->nullable(); // "Every morning at 7", shown to readers
            $table->string('kind', 16)->default('manual'); // manual, digest
            $table->jsonb('category_ids')->nullable(); // digest: stories from these sections (all when empty)
            $table->string('send_time', 5)->nullable(); // digest: "07:00", newsroom's clock
            $table->jsonb('weekdays')->nullable(); // digest: ISO days 1-7
            $table->unsignedSmallInteger('max_stories')->default(8);
            $table->boolean('is_public')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampTz('archived_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('newsletter_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('list_id')->constrained('newsletter_lists')->cascadeOnDelete();
            $table->string('email', 190);
            $table->unsignedBigInteger('reader_id')->nullable()->index();
            $table->string('status', 16)->default('pending'); // pending, confirmed, unsubscribed, bounced
            $table->string('source', 32); // form, account, import
            $table->timestampTz('consented_at');
            $table->timestampTz('confirmed_at')->nullable();
            $table->timestampTz('unsubscribed_at')->nullable();
            $table->timestampsTz();

            $table->unique(['list_id', 'email']);
            $table->index(['list_id', 'status']);
            $table->index('email');
        });

        Schema::create('newsletter_issues', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('list_id')->constrained('newsletter_lists')->cascadeOnDelete();
            $table->string('subject', 200);
            $table->string('preheader', 200)->nullable();
            $table->text('intro')->nullable();
            $table->jsonb('article_ids');
            $table->string('status', 16)->default('draft'); // draft, scheduled, sending, sent
            $table->boolean('is_digest')->default(false);
            $table->timestampTz('scheduled_at')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->unsignedInteger('recipients')->default(0);
            $table->unsignedInteger('delivered')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('newsletter_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('issue_id')->constrained('newsletter_issues')->cascadeOnDelete();
            $table->unsignedBigInteger('subscription_id');
            $table->string('status', 16)->default('queued'); // queued, sent, failed
            $table->string('provider_id', 190)->nullable();
            $table->string('error', 300)->nullable();
            $table->timestampTz('sent_at')->nullable();

            $table->unique(['issue_id', 'subscription_id']);
            $table->index(['issue_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_deliveries');
        Schema::dropIfExists('newsletter_issues');
        Schema::dropIfExists('newsletter_subscriptions');
        Schema::dropIfExists('newsletter_lists');
    }
};
