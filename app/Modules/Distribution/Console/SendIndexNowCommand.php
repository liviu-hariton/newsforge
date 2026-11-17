<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Console;

use App\Modules\Distribution\Actions\SendIndexNow;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Send the changed addresses to IndexNow (production only)')]
#[Signature('distribution:indexnow')]
final class SendIndexNowCommand extends Command
{
    public function handle(SendIndexNow $send): int
    {
        $this->components->info(sprintf('%d address(es) sent.', $send->handle()));

        return self::SUCCESS;
    }
}
