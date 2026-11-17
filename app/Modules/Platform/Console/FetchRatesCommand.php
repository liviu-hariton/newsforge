<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Currency\FetchBnrRates;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * The scheduled BNR fetch. It fails (and the scheduler shows the run red)
 * when BNR cannot be read, and also when BNR answers but its newest rate is
 * more than STALE_DAYS old: a feed that stops moving must not look healthy.
 */
#[Description('Fetch BNR reference exchange rates (the last ten banking days, or a whole year)')]
#[Signature('currency:fetch-rates {--year= : load a whole year from the BNR archive, e.g. 2025}')]
final class FetchRatesCommand extends Command
{
    /** Longest gap between banking days: a long weekend with a holiday on each side. */
    private const int STALE_DAYS = 4;

    public function handle(FetchBnrRates $fetch): int
    {
        $option = $this->option('year');
        $year = null;

        if (is_string($option) && $option !== '') {
            if (preg_match('/^\d{4}$/', $option) !== 1 || (int) $option < 2005 || (int) $option > (int) now()->format('Y')) {
                $this->components->error('--year must be a year from 2005 to this year.');

                return self::FAILURE;
            }

            $year = (int) $option;
        }

        try {
            $result = $fetch->handle($year);
        } catch (Throwable $throwable) {
            $this->components->error('BNR rates were not stored; the last ones stay in use. '.$throwable->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf('Stored %d rates for %d banking days; the newest are from %s.', $result['rates'], $result['days'], $result['latest']->format('d.m.Y')));

        $age = (int) $result['latest']->diffInDays(today());

        if ($year === null && $age > self::STALE_DAYS) {
            $this->components->error(sprintf('BNR’s newest rate is %d days old: the feed has stopped moving.', $age));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
