<?php

declare(strict_types=1);

namespace App\Modules\Trust\Actions;

use App\Modules\Trust\Models\Funding;
use App\Modules\Trust\Models\Owner;
use App\Modules\Trust\Settings\OwnershipSettings;
use Brick\Math\RoundingMode;
use Brick\Money\Money;
use Illuminate\Support\Facades\DB;

/** Replaces the ownership and funding disclosure with what the form holds. */
final readonly class SaveOwnership
{
    public function __construct(private OwnershipSettings $settings) {}

    /**
     * @param  list<array<string, mixed>>  $owners
     * @param  list<array<string, mixed>>  $funding  amounts in major units, as typed
     * @param  array{registration_number: ?string, tax_id: ?string, registry_url: ?string, reviewed_on: ?string}  $details
     */
    public function handle(array $owners, array $funding, array $details): void
    {
        DB::transaction(function () use ($owners, $funding, $details): void {
            Owner::query()->delete();
            Funding::query()->delete();

            foreach ($owners as $position => $row) {
                Owner::query()->create([
                    'kind' => $this->text($row['kind'] ?? null) ?? 'direct',
                    'name' => $this->text($row['name'] ?? null) ?? '',
                    'entity' => $this->text($row['entity'] ?? null) ?? 'other',
                    'country' => $this->text($row['country'] ?? null),
                    'share' => is_numeric($row['share'] ?? null) ? round((float) $row['share'], 2) : null,
                    'through' => $this->text($row['through'] ?? null),
                    'note' => $this->text($row['note'] ?? null),
                    'position' => $position,
                ]);
            }

            foreach ($funding as $position => $row) {
                $currency = $this->text($row['currency'] ?? null) ?? config()->string('newsforge.currency');
                $amount = is_numeric($row['amount'] ?? null) ? (string) $row['amount'] : '0';

                Funding::query()->create([
                    'year' => is_numeric($row['year'] ?? null) ? (int) $row['year'] : (int) now()->format('Y'),
                    'source' => $this->text($row['source'] ?? null) ?? 'state_advertising',
                    'payer' => $this->text($row['payer'] ?? null),
                    'amount' => Money::of($amount, $currency, roundingMode: RoundingMode::HalfUp)->getMinorAmount()->toInt(),
                    'currency' => $currency,
                    'position' => $position,
                ]);
            }

            $this->settings->registration_number = $this->text($details['registration_number']);
            $this->settings->tax_id = $this->text($details['tax_id']);
            $this->settings->registry_url = $this->text($details['registry_url']);
            $this->settings->reviewed_on = $this->text($details['reviewed_on']);
            $this->settings->save();
        });
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
