<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invoices Newsforge issues itself (the PDF invoicing option, for newsrooms
 * without an invoicing service): a gapless number per series, and a frozen
 * copy of what each invoice says, so its PDF is the same whenever it is drawn.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_sequences', function (Blueprint $table): void {
            $table->string('series', 20)->primary();
            $table->unsignedBigInteger('last_number')->default(0);
        });

        Schema::create('generated_invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('series', 20);
            $table->string('number', 20);
            $table->string('kind', 12)->default('invoice'); // invoice, credit
            $table->date('issued_on');
            $table->jsonb('data');
            $table->timestampsTz();
            $table->unique(['series', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_invoices');
        Schema::dropIfExists('invoice_sequences');
    }
};
