<?php

declare(strict_types=1);

namespace App\Modules\Search\Console;

use App\Modules\Search\Actions\RebuildSearchIndex;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Rebuild the search index (searches keep answering from the old index until the new one is ready)')]
#[Signature('search:rebuild')]
final class RebuildSearchCommand extends Command
{
    public function handle(RebuildSearchIndex $rebuild): int
    {
        $this->components->info(sprintf('%d stories indexed.', $rebuild->handle()));

        return self::SUCCESS;
    }
}
