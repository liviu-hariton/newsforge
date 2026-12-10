<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A monthly gift can be given without a reader account (when the newsroom
 * has accounts off): its card is kept without a reader, only for that gift,
 * and deleted when the gift stops.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_cards', function (Blueprint $table): void {
            $table->unsignedBigInteger('reader_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('payment_cards')->whereNull('reader_id')->delete();

        Schema::table('payment_cards', function (Blueprint $table): void {
            $table->unsignedBigInteger('reader_id')->nullable(false)->change();
        });
    }
};
