<?php

declare(strict_types=1);

namespace App\Modules\Platform\Install;

use App\Enums\SystemRole;
use App\Models\User;
use Illuminate\Database\Migrations\Migrator;
use Throwable;

/**
 * The install wizard's steps in order (PLAN › Install wizard) and what each
 * one needs done first: the newsroom's settings need the database, and the
 * steps after the owner need the owner account.
 */
final readonly class Wizard
{
    /** Step => its page. */
    public const array STEPS = [
        'token' => 'install.welcome',
        'environment' => 'install.environment',
        'database' => 'install.database',
        'newsroom' => 'install.newsroom',
        'owner' => 'install.owner',
        'languages' => 'install.languages',
        'email' => 'install.email',
        'services' => 'install.services',
        'crawlers' => 'install.crawlers',
        'background' => 'install.background',
        'start' => 'install.start',
    ];

    public function __construct(private Migrator $migrator) {}

    /** 1-based, for "step 4 of 11". */
    public function number(string $step): int
    {
        $index = array_search($step, array_keys(self::STEPS), true);

        return $index === false ? 1 : $index + 1;
    }

    /** The page after this step. */
    public function next(string $step): string
    {
        $keys = array_keys(self::STEPS);
        $index = array_search($step, $keys, true);

        return self::STEPS[$keys[min(count($keys) - 1, ($index === false ? 0 : $index) + 1)]];
    }

    /** The page before this step, or null on the first. */
    public function previous(string $step): ?string
    {
        $keys = array_keys(self::STEPS);
        $index = array_search($step, $keys, true);

        return $index === false || $index === 0 ? null : self::STEPS[$keys[$index - 1]];
    }

    /** The page to go back to when a step comes too early, or null when it may open. */
    public function blockedBy(string $step): ?string
    {
        $number = $this->number($step);

        if ($number > $this->number('database') && $this->pendingMigrations() !== 0) {
            return self::STEPS['database'];
        }

        if ($number > $this->number('owner') && ! $this->ownerExists()) {
            return self::STEPS['owner'];
        }

        return null;
    }

    /** Migrations not yet run; -1 when the database cannot be read. */
    public function pendingMigrations(): int
    {
        try {
            $ran = $this->migrator->getRepository()->repositoryExists() ? $this->migrator->getRepository()->getRan() : [];
            $files = $this->migrator->getMigrationFiles([database_path('migrations'), ...$this->migrator->paths()]);

            return count(array_diff(array_keys($files), $ran));
        } catch (Throwable) {
            return -1;
        }
    }

    public function owner(): ?User
    {
        return rescue(static fn (): ?User => User::role(SystemRole::Owner->value)->oldest('id')->first(), null, report: false);
    }

    public function ownerExists(): bool
    {
        return $this->owner() instanceof User;
    }
}
