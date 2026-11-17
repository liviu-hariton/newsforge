<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Card payments (adapted from SyncSHOP's Checkout): one row per attempt, for
 * whatever is being paid (a membership, a donation, later a paid listing).
 * Money in integer minor units with its currency. Saved cards only with the
 * reader's yes, tokens encrypted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->string('payable_type', 20);
            $table->unsignedBigInteger('payable_id');
            $table->unsignedBigInteger('reader_id')->nullable()->index();
            $table->string('driver', 40);
            $table->uuid('reference')->unique();
            $table->bigInteger('amount');
            $table->bigInteger('fee')->nullable();
            $table->char('currency', 3);
            $table->string('outcome', 20)->default('awaiting');
            $table->string('provider_reference', 191)->nullable()->index();
            $table->string('reason_code', 60)->nullable();
            $table->text('reason_message')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->bigInteger('refunded_amount')->default(0);
            $table->text('return_to')->nullable();
            $table->boolean('save_card')->default(false);
            $table->timestampsTz();

            $table->index(['payable_type', 'payable_id', 'created_at']);
        });

        Schema::create('payment_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reader_id')->constrained()->cascadeOnDelete();
            $table->string('driver', 40);
            $table->text('token');
            $table->text('provider_customer')->nullable();
            $table->string('brand', 20)->nullable();
            $table->string('last4', 4)->nullable();
            $table->unsignedTinyInteger('exp_month')->nullable();
            $table->unsignedSmallInteger('exp_year')->nullable();
            $table->unsignedBigInteger('payment_id')->nullable()->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_cards');
        Schema::dropIfExists('payments');
    }
};
