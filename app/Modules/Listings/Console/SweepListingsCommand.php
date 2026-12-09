<?php

declare(strict_types=1);

namespace App\Modules\Listings\Console;

use App\Modules\Listings\Actions\Publication;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Every hour: listings whose time is up come down; authors whose listing ends soon are told they can renew it. */
#[Description('Expire listings and send renewal notices')]
#[Signature('listings:sweep')]
final class SweepListingsCommand extends Command
{
    public function handle(Publication $publication): int
    {
        $this->info(sprintf('%d listing(s) expired.', $publication->sweep()));

        return self::SUCCESS;
    }
}
