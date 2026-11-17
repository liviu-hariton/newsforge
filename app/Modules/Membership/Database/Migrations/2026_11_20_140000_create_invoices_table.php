<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invoices for membership payments (PLAN › Reader revenue), issued by the
 * newsroom's invoicing service (SmartBill, Oblio, FGO from SyncSHOP). One per
 * payment, never two; the PDF is kept on the private disk once fetched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('payment_id')->unique();
            $table->unsignedBigInteger('reader_id')->nullable()->index();
            $table->unsignedBigInteger('membership_id')->nullable()->index();
            $table->string('driver', 40);
            $table->string('status', 12); // issued, failed
            $table->string('series', 40)->nullable();
            $table->string('number', 40)->nullable();
            $table->date('issued_on')->nullable();
            $table->string('external_id', 191)->nullable();
            $table->bigInteger('amount');
            $table->char('currency', 3);
            $table->string('pdf_path')->nullable();
            $table->string('e_factura_status', 40)->nullable();
            $table->text('error')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestampsTz();
        });

        Schema::table('memberships', function (Blueprint $table): void {
            // Who the invoice is made out to, as the reader gave it when joining (a company, optional).
            $table->jsonb('billing')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('memberships', fn (Blueprint $table) => $table->dropColumn('billing'));
        Schema::dropIfExists('invoices');
    }
};
