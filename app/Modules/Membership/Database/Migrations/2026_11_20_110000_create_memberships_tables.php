<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Memberships (PLAN › Reader revenue): plans with a price per currency, and
 * each reader's membership with its period, its saved card and its retries
 * (SyncSHOP's subscription engine, paid by payments instead of orders).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_plans', function (Blueprint $table): void {
            $table->id();
            $table->jsonb('name');
            $table->jsonb('description')->nullable();
            $table->jsonb('benefits')->nullable(); // per locale: list of lines
            $table->string('interval', 5); // week, month, year
            $table->unsignedSmallInteger('interval_count')->default(1);
            $table->jsonb('prices'); // {"RON": 2900, "EUR": 600}, minor units
            $table->boolean('ad_free')->default(true);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->integer('position')->default(0);
            $table->timestampsTz();
        });

        Schema::create('memberships', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('plan_id')->constrained('membership_plans');
            $table->foreignId('reader_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12)->index(); // pending, active, past_due, paused, cancelled
            $table->char('currency', 3);
            $table->bigInteger('amount');
            $table->string('interval', 5);
            $table->unsignedSmallInteger('interval_count');
            $table->string('locale', 8)->default('ro');
            $table->unsignedBigInteger('card_id')->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('current_period_end')->nullable()->index();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampTz('paused_at')->nullable();
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->timestampTz('next_attempt_at')->nullable()->index();
            $table->text('last_failure')->nullable();
            $table->timestampsTz();

            $table->index(['reader_id', 'status']);
        });

        Schema::create('membership_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('note')->nullable();
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_events');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('membership_plans');
    }
};
