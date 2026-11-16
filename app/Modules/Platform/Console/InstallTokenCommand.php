<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Install\InstallState;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Prints the install wizard's setup token; composer install only says where to find it. */
#[Description('Show the one-time token the install wizard asks for')]
#[Signature('newsforge:install-token {--where : say where the token is without printing it (composer install output may land in logs)}')]
final class InstallTokenCommand extends Command
{
    public function handle(InstallState $install): int
    {
        if ($install->isInstalled()) {
            $this->components->info('Newsforge is installed; the wizard is closed.');

            return self::SUCCESS;
        }

        if ($this->option('where')) {
            $install->token();
            $this->components->info('Newsforge is not installed yet. Run `php artisan newsforge:install-token` on the server to see the setup token for /install.');

            return self::SUCCESS;
        }

        $this->components->info('Open /install in the browser and enter this setup token:');
        $this->line('  '.$install->token());
        $this->newLine();

        return self::SUCCESS;
    }
}
