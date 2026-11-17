<?php

declare(strict_types=1);

namespace App\Modules\Trust\Data;

/** One year of public advertising income, by source (EMFA Art. 6(1)(d)). */
final readonly class FundingYear
{
    /**
     * @param  list<FundingEntry>  $stateAdvertising
     * @param  list<FundingEntry>  $thirdCountry
     */
    public function __construct(
        public int $year,
        public array $stateAdvertising,
        public array $thirdCountry,
    ) {}

    /**
     * Totals per currency, minor units.
     *
     * @param  list<FundingEntry>  $entries
     * @return array<string, int>
     */
    public static function totals(array $entries): array
    {
        $totals = [];

        foreach ($entries as $entry) {
            $totals[$entry->currency] = ($totals[$entry->currency] ?? 0) + $entry->amount;
        }

        return $totals;
    }
}
