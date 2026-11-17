<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reference rates against RON, the base currency: `rate` is how many RON
     * one unit of `currency` is worth on `rate_date` (BNR's own quotation,
     * 1 EUR = 5.3498 RON). RON itself is never stored; cross rates such as
     * EUR → HUF go through RON when read. BNR publishes on banking days only,
     * so a weekend or a holiday has no row and takes the last one before it.
     */
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->id();
            $table->char('currency', 3);
            $table->decimal('rate', 20, 10);
            $table->date('rate_date');
            $table->string('source', 16)->default('bnr');
            $table->timestamps();

            $table->unique(['currency', 'source', 'rate_date']);
        });

        DB::statement('ALTER TABLE exchange_rates ADD CONSTRAINT exchange_rates_rate_positive CHECK (rate > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
