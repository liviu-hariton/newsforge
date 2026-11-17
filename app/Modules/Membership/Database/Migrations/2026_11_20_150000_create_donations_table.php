<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Donations (PLAN › Reader revenue): a one-off gift from anyone, or a monthly
 * one from a reader with an account, charged on the card they agreed to keep.
 * A donation is not a membership: it opens nothing and is not invoiced.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->unsignedBigInteger('reader_id')->nullable()->index();
            $table->string('name', 120);
            $table->string('email', 190);
            $table->bigInteger('amount');
            $table->char('currency', 3);
            $table->string('frequency', 10); // once, monthly
            $table->string('status', 12)->index(); // pending, paid (once), active, cancelled (monthly), failed
            $table->boolean('is_public')->default(false); // named on the supporters page, with the donor's yes
            $table->string('public_name', 120)->nullable();
            $table->string('locale', 8)->default('ro');
            $table->unsignedBigInteger('card_id')->nullable();
            $table->timestampTz('next_charge_at')->nullable()->index();
            $table->timestampTz('last_paid_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
