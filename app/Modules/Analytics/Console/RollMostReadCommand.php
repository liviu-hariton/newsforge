<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Console;

use App\Modules\Analytics\Contracts\MostRead;
use App\Modules\Analytics\Support\DatabaseCounts;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('analytics:most-read')]
#[Description('Work out the most read stories per edition and period from the page counts.')]
final class RollMostReadCommand extends Command
{
    public function handle(DatabaseCounts $counts, Editions $editions): int
    {
        foreach ($editions->enabled() as $locale) {
            foreach ([MostRead::DAY, MostRead::WEEK, MostRead::MONTH] as $period) {
                $counts->roll($locale, $period);
            }
        }

        return self::SUCCESS;
    }
}
