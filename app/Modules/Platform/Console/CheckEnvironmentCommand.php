<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Install\EnvironmentCheck;
use App\Modules\Platform\Preflight\CheckLevel;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Check that this server can run Newsforge (PHP, files, PostgreSQL, Redis, scheduler)')]
#[Signature('newsforge:check')]
final class CheckEnvironmentCommand extends Command
{
    public function handle(EnvironmentCheck $environment): int
    {
        $blocking = 0;

        foreach ($environment->run() as $area => $checks) {
            $this->components->twoColumnDetail('<fg=gray>'.mb_strtoupper((string) __('platform.install.areas.'.$area)).'</>');

            foreach ($checks as $check) {
                $state = match (true) {
                    $check->ok => '<fg=green>ok</>',
                    $check->level === CheckLevel::Fail => '<fg=red>FAIL</> '.$check->hint,
                    default => '<fg=yellow>warn</> '.$check->hint,
                };
                $this->components->twoColumnDetail($check->label, $state);

                if (! $check->ok && $check->level === CheckLevel::Fail) {
                    $blocking++;
                }
            }
        }

        $this->newLine();

        if ($blocking > 0) {
            $this->components->error(sprintf('%d blocking problem(s).', $blocking));

            return self::FAILURE;
        }

        $this->components->info('This server can run Newsforge.');

        return self::SUCCESS;
    }
}
