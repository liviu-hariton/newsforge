<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Direct and house campaigns: a labelled card (image, headline, advertiser)
 * in named slots, by section and dates, counted by impressions and clicks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('kind', 8)->default('direct'); // direct, house
            $table->string('advertiser', 160);
            $table->string('paid_by', 160)->nullable();
            $table->string('headline', 120);
            $table->string('text', 240)->nullable();
            $table->string('link_url', 500);
            $table->unsignedBigInteger('media_id')->nullable();
            $table->jsonb('slots');
            $table->jsonb('category_ids')->nullable();
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('weight')->default(1);
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->timestampsTz();
            $table->index(['is_active', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_campaigns');
    }
};
