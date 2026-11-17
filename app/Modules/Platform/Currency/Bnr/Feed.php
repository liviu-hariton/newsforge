<?php

declare(strict_types=1);

namespace App\Modules\Platform\Currency\Bnr;

use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use SimpleXMLElement;
use Throwable;

/**
 * Reads BNR's reference-rate documents (nbrfxrates.xml, the 10-day file and
 * the yearly archives share one schema): one <Cube date="…"> per banking day,
 * each with <Rate currency="EUR">5.3498</Rate> lines. Some currencies are
 * quoted per 100 units (multiplier="100", e.g. HUF, JPY); rates come back per
 * single unit, as exact decimals.
 *
 * @see https://curs.bnr.ro/nbrfxrates.xml
 */
final readonly class Feed
{
    /**
     * @return array<string, array<string, BigDecimal>> RON per unit, by date (Y-m-d), then currency
     *
     * @throws InvalidFeed
     */
    public function parse(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $document = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (! $document instanceof SimpleXMLElement || $document->getName() !== 'DataSet') {
            throw new InvalidFeed('The BNR answer is not a rates document (expected <DataSet>).');
        }

        $origin = (string) $document->Body->OrigCurrency;

        if ($origin !== 'RON') {
            throw new InvalidFeed(sprintf('The BNR document quotes against "%s", not RON.', $origin));
        }

        $days = [];

        foreach ($document->Body->Cube as $cube) {
            $date = $this->date((string) $cube['date']);
            $rates = [];

            foreach ($cube->Rate as $line) {
                $currency = (string) $line['currency'];
                $value = trim((string) $line);
                $multiplier = isset($line['multiplier']) ? (string) $line['multiplier'] : '1';

                if (preg_match('/^[A-Z]{3}$/', $currency) !== 1 || preg_match('/^\d+(\.\d+)?$/', $value) !== 1 || preg_match('/^[1-9]\d*$/', $multiplier) !== 1) {
                    continue;
                }

                $rate = BigDecimal::of($value)->dividedByExact($multiplier);

                if ($rate->isPositive()) {
                    $rates[$currency] = $rate;
                }
            }

            if ($rates !== []) {
                $days[$date] = $rates;
            }
        }

        if ($days === []) {
            throw new InvalidFeed('The BNR document holds no rates.');
        }

        ksort($days);

        return $days;
    }

    private function date(string $value): string
    {
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            $date = null;
        }

        if (! $date instanceof CarbonImmutable || $date->format('Y-m-d') !== $value) {
            throw new InvalidFeed(sprintf('The BNR document has a day dated "%s".', $value));
        }

        return $value;
    }
}
