<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Listings (PLAN › Listings): events, classifieds and jobs in one table,
 * because they share submission, moderation, payment and expiry. The columns
 * of one type stay empty on the others.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 12); // event, classified, job
            $table->jsonb('name'); // translatable
            $table->string('slug', 80);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampsTz();

            $table->unique(['type', 'slug']);
        });

        Schema::create('listings', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 12);
            // pending (waits for a moderator), awaiting_payment (approved, not paid), published,
            // rejected, expired, removed (after a report or by a moderator), withdrawn (by its author)
            $table->string('status', 20)->default('pending');
            $table->string('locale', 8);
            $table->foreignId('category_id')->nullable()->constrained('listing_categories')->nullOnDelete();
            $table->string('title', 160);
            $table->string('slug', 180);
            $table->text('body');
            $table->unsignedBigInteger('reader_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // Who answers: the e-mail is never shown (messages and applications are relayed).
            $table->string('contact_name', 120);
            $table->string('contact_email', 190);
            $table->string('contact_phone', 40)->nullable();

            // Where: a venue or address; online for a webinar or a remote job.
            $table->string('venue', 200)->nullable();
            $table->string('street', 200)->nullable();
            $table->string('locality', 120)->nullable();
            $table->string('region', 120)->nullable();
            $table->char('country', 2)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->boolean('online')->default(false);
            $table->string('online_url', 500)->nullable();

            // Events: when, how often, who organises, tickets.
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->boolean('all_day')->default(false);
            $table->string('recurrence', 8)->nullable(); // weekly, monthly
            $table->date('recurrence_until')->nullable();
            $table->string('organiser', 200)->nullable();
            $table->string('organiser_url', 500)->nullable();
            $table->string('ticket_url', 500)->nullable();

            // Money: a classified's price, an event's ticket, a job's salary range (minor units).
            $table->bigInteger('price')->nullable();
            $table->bigInteger('price_max')->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('price_unit', 8)->nullable(); // job salary: hour, month, year
            $table->boolean('negotiable')->default(false);

            // Classifieds: what kind of offer, from whom.
            $table->string('offer', 12)->nullable(); // sale, wanted, rent, service, free
            $table->string('seller', 12)->nullable(); // private, business

            // Jobs: the employer and how to apply.
            $table->string('employer', 200)->nullable();
            $table->string('employer_url', 500)->nullable();
            $table->string('employment', 16)->nullable(); // full_time, part_time, contract, temporary, internship, volunteer
            $table->string('apply_url', 500)->nullable();
            $table->date('deadline')->nullable(); // applications close at the end of this day

            // Payment: a fee for publishing, and an optional featured placement.
            $table->bigInteger('fee')->default(0);
            $table->unsignedSmallInteger('featured_days')->default(0);
            $table->timestampTz('featured_until')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->string('payment_reference', 64)->nullable();
            $table->jsonb('billing')->nullable();

            $table->timestampTz('submitted_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('reminded_at')->nullable();
            $table->unsignedSmallInteger('renewals')->default(0);
            $table->timestampsTz();

            $table->index(['type', 'status', 'locale']);
            $table->index(['status', 'expires_at']);
            $table->index(['type', 'starts_at']);
        });

        // Notices about listings (DSA Art. 16), from anyone, signed in or not.
        Schema::create('listing_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('reader_id')->nullable()->index();
            $table->text('name');
            $table->text('email');
            $table->string('category', 40);
            $table->text('explanation');
            $table->boolean('claims_illegal')->default(false);
            $table->string('status', 12)->default('open')->index(); // open, actioned, dismissed
            $table->text('decision_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampTz('notified_at')->nullable();
            $table->string('locale', 8)->default('ro');
            $table->timestampsTz();
        });

        // Every moderation decision, for the statements of reasons (Art. 17) and the transparency report (Art. 24).
        Schema::create('listing_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('reader_id')->nullable()->index();
            $table->string('action', 20); // approved, rejected, removed, restored, expired
            $table->string('ground', 12)->nullable(); // terms, illegal
            $table->string('category', 40)->nullable();
            $table->text('explanation')->nullable();
            $table->boolean('automated')->default(false);
            $table->string('source', 12)->default('own'); // own, notice
            $table->unsignedBigInteger('report_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestampTz('notified_at')->nullable();
            $table->timestampTz('created_at');

            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_decisions');
        Schema::dropIfExists('listing_reports');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('listing_categories');
    }
};
