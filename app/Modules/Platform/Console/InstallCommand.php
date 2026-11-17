<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Actions\Install\CreateOwner;
use App\Modules\Platform\Install\EnvironmentCheck;
use App\Modules\Platform\Install\InstallState;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * The install wizard's steps for scripted and container installs: checks,
 * migrations, permissions, the owner account. The owner's password is read
 * at a hidden prompt or from NEWSFORGE_OWNER_PASSWORD, never from an argument
 * (it would stay in the shell history).
 */
#[Description('Install Newsforge from the command line')]
#[Signature('newsforge:install
        {--name= : the owner\'s name}
        {--email= : the owner\'s email address}
        {--demo : start with the demo newsroom (Gazeta Deltei) instead of an empty one}
        {--force : run again on an installed newsroom (migrations and permissions only)}')]
final class InstallCommand extends Command
{
    public function handle(InstallState $install, EnvironmentCheck $environment, CreateOwner $createOwner): int
    {
        $installed = $install->isInstalled();

        if ($installed && ! $this->option('force')) {
            $this->components->error('Newsforge is already installed. Use --force to run migrations and sync permissions and address data again.');

            return self::FAILURE;
        }

        if ($environment->blocks()) {
            $this->call('newsforge:check');

            return self::FAILURE;
        }

        $this->call('migrate', ['--force' => true]);
        $this->call('permissions:sync');

        if ($installed) {
            return self::SUCCESS;
        }

        $name = $this->option('name');
        $email = $this->option('email');
        $env = getenv('NEWSFORGE_OWNER_PASSWORD');
        $data = [
            'name' => is_string($name) && $name !== '' ? $name : $this->ask('Owner name'),
            'email' => is_string($email) && $email !== '' ? $email : $this->ask('Owner email address'),
            'password' => is_string($env) && $env !== '' ? $env : $this->secret('Owner password (at least 12 characters)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        /** @var array{name: string, email: string, password: string} $valid */
        $valid = $validator->validated();
        $owner = $createOwner->handle($valid['name'], $valid['email'], $valid['password']);
        $install->markInstalled();

        if ($this->option('demo')) {
            $this->call('newsforge:demo');
        }

        $this->components->info(sprintf('Newsforge is installed. Sign in at %s as %s and set up two-factor authentication.', url('/admin'), $owner->email));

        return self::SUCCESS;
    }
}
