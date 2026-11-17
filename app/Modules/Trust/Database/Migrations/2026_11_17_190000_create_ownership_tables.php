<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The ownership and funding disclosure (EMFA Art. 6(1)): who owns the
 * newsroom directly, indirectly and in the end (beneficial owners), and the
 * yearly totals of state advertising and of advertising paid by public
 * authorities of countries outside the EU.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ownership_owners', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 16); // direct, indirect, beneficial
            $table->string('name', 200);
            $table->string('entity', 16); // person, company, public_body, other
            $table->char('country', 2)->nullable();
            $table->decimal('share', 5, 2)->nullable();
            $table->string('through', 200)->nullable();
            $table->string('note', 300)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampsTz();
        });

        Schema::create('ownership_funding', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('source', 32); // state_advertising, third_country_advertising
            $table->string('payer', 200)->nullable();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampsTz();

            $table->index(['year', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ownership_funding');
        Schema::dropIfExists('ownership_owners');
    }
};
