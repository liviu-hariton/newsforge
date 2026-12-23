<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Listing plans and orders, and listings from people without an account.
 *
 * The fees in the settings become each type's first plans, and what a
 * listing cost and whether it was paid moves from the listing to an order of
 * its own, so a renewal can wait for its payment while the listing stays up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 12); // event, classified, job
            $table->jsonb('name'); // translatable
            $table->jsonb('description')->nullable(); // translatable
            $table->bigInteger('price')->default(0); // minor units, the newsroom's currency; 0 = free
            $table->bigInteger('member_price')->nullable(); // null = the same price, 0 = free for members
            $table->unsignedSmallInteger('days')->nullable(); // null for events: they end on their own
            $table->unsignedSmallInteger('photos')->default(1);
            $table->unsignedSmallInteger('featured_days')->default(0);
            $table->string('audience', 12)->default('everyone'); // everyone, accounts, members
            $table->unsignedSmallInteger('max_active')->nullable(); // listings one person may have at once; null = no limit
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false); // chosen beforehand on the form
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampsTz();

            $table->index(['type', 'is_active', 'position']);
        });

        Schema::create('listing_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('listing_plans')->nullOnDelete();
            $table->string('plan_name', 120);
            $table->boolean('renewal')->default(false);
            $table->bigInteger('amount');
            $table->char('currency', 3);
            // The plan as it was when it was chosen: a later change to the plan changes nothing here.
            $table->unsignedSmallInteger('days')->nullable();
            $table->unsignedSmallInteger('photos')->default(1);
            $table->unsignedSmallInteger('featured_days')->default(0);
            $table->jsonb('billing')->nullable();
            $table->timestampTz('start_consent_at')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->string('payment_reference', 64)->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampsTz();

            $table->index(['listing_id', 'paid_at', 'cancelled_at']);
        });

        Schema::table('listings', function (Blueprint $table): void {
            $table->foreignId('plan_id')->nullable()->constrained('listing_plans')->nullOnDelete();
            $table->unsignedSmallInteger('days')->nullable();
            $table->unsignedSmallInteger('photo_limit')->nullable();
            // Sent without an account: the address the author confirmed. Never shown.
            $table->string('author_email', 190)->nullable()->index();
            $table->timestampTz('confirmed_at')->nullable();
        });

        $this->plansFromFees();
        $this->ordersFromListings();

        Schema::table('listings', function (Blueprint $table): void {
            $table->dropColumn(['fee', 'paid_at', 'payment_reference', 'billing']);
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table): void {
            $table->bigInteger('fee')->default(0);
            $table->timestampTz('paid_at')->nullable();
            $table->string('payment_reference', 64)->nullable();
            $table->jsonb('billing')->nullable();
        });

        foreach (DB::table('listing_orders')->whereNull('cancelled_at')->orderBy('id')->get() as $order) {
            DB::table('listings')->where('id', $order->listing_id)->update(['fee' => $order->amount, 'paid_at' => $order->paid_at, 'payment_reference' => $order->payment_reference, 'billing' => $order->billing]);
        }

        // Without accounts there is nobody to answer for these.
        DB::table('listings')->whereNotNull('author_email')->whereNull('reader_id')->delete();

        Schema::table('listings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn(['days', 'photo_limit', 'author_email', 'confirmed_at']);
        });
        Schema::dropIfExists('listing_orders');
        Schema::dropIfExists('listing_plans');
    }

    private function plansFromFees(): void
    {
        $fees = $this->setting('fees');
        $featured = $this->setting('featured_fees');
        $now = now();

        foreach (['event', 'classified', 'job'] as $type) {
            $fee = $this->number($fees[$type] ?? 0);
            $extra = $this->number($featured[$type] ?? 0);
            $plan = [
                'type' => $type,
                'days' => $this->days($type),
                'photos' => $this->photos($type),
                'audience' => 'everyone',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            DB::table('listing_plans')->insert([
                ...$plan,
                'name' => $this->json($fee > 0 ? ['ro' => 'Standard', 'en' => 'Standard'] : ['ro' => 'Gratuit', 'en' => 'Free']),
                'price' => $fee,
                'position' => 0,
            ]);

            if ($extra > 0) {
                DB::table('listing_plans')->insert([
                    ...$plan,
                    'name' => $this->json(['ro' => 'Promovat', 'en' => 'Promoted']),
                    'price' => $fee + $extra,
                    'featured_days' => max(1, $this->number($this->setting('featured_days')[0] ?? 7)),
                    'position' => 1,
                ]);
            }
        }
    }

    private function ordersFromListings(): void
    {
        foreach (DB::table('listings')->where('fee', '>', 0)->orderBy('id')->get() as $listing) {
            $type = is_string($listing->type) ? $listing->type : 'classified';
            $expires = is_string($listing->expires_at) ? strtotime($listing->expires_at) : false;
            $renewal = $listing->renewals > 0 && $listing->published_at !== null;
            DB::table('listing_orders')->insert([
                'listing_id' => $listing->id,
                'plan_name' => 'Standard',
                'renewal' => $renewal,
                'amount' => $listing->fee,
                'currency' => $listing->currency ?? config('newsforge.currency'),
                'days' => $this->days($type),
                'photos' => $this->photos($type),
                'featured_days' => $renewal ? 0 : $listing->featured_days,
                'billing' => $listing->billing,
                'paid_at' => $listing->paid_at,
                'payment_reference' => $listing->payment_reference,
                'created_at' => $listing->submitted_at ?? $listing->created_at,
                'updated_at' => $listing->updated_at,
            ]);

            // A renewal nobody paid for took the listing down; the days it had left were its own.
            if ($renewal && $listing->paid_at === null && $listing->status === 'awaiting_payment') {
                DB::table('listings')->where('id', $listing->id)->update(['status' => $expires !== false && $expires > time() ? 'published' : 'expired']);
            }
        }
    }

    private function days(string $type): ?int
    {
        return $type === 'event' ? null : max(1, $this->number($this->setting('durations')[$type] ?? 30));
    }

    private function photos(string $type): int
    {
        return $type === 'classified' ? max(1, $this->number($this->setting('max_photos')[0] ?? 6)) : 1;
    }

    /** @return array<array-key, mixed> a listings setting as stored (a single value as its only item) */
    private function setting(string $name): array
    {
        $payload = DB::table('settings')->where('group', 'listings')->where('name', $name)->value('payload');

        return is_string($payload) ? (array) json_decode($payload, true) : [];
    }

    private function number(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /** @param array<string, string> $texts */
    private function json(array $texts): string
    {
        return (string) json_encode($texts, JSON_UNESCAPED_UNICODE);
    }
};
