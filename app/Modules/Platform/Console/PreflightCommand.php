<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Preflight\CheckLevel;
use App\Modules\Platform\Preflight\Preflight;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Check that the configuration and server are fit for production')]
#[Signature('app:preflight {--strict : treat warnings as failures}')]
final class PreflightCommand extends Command
{
    public function handle(Preflight $preflight): int
    {
        $failures = 0;
        $warnings = 0;

        foreach ($preflight->run() as $check) {
            if ($check->ok) {
                $this->components->twoColumnDetail($check->label, '<fg=green>ok</>');

                continue;
            }

            if ($check->level === CheckLevel::Fail) {
                $failures++;
                $this->components->twoColumnDetail($check->label, '<fg=red>FAIL</> '.$check->hint);
            } else {
                $warnings++;
                $this->components->twoColumnDetail($check->label, '<fg=yellow>warn</> '.$check->hint);
            }
        }

        $this->newLine();

        if ($failures > 0 || ($this->option('strict') && $warnings > 0)) {
            $this->components->error(sprintf('%d failure(s), %d warning(s).', $failures, $warnings));

            return self::FAILURE;
        }

        $this->components->info(sprintf('Ready (%d warning(s)).', $warnings));

        return self::SUCCESS;
    }
}
