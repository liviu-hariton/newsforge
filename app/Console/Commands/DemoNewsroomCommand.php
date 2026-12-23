<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Content\Models\Article;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Models\Category;
use App\Support\Demo\DemoAccounts;
use App\Support\Demo\GazetaDeltei;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Builds the demo newsroom (Gazeta Deltei) into an empty install: the
 * wizard's "start with the demo" choice, local development and the demo
 * site. --reset wipes the database first and only runs on an install marked
 * as the demo (NEWSFORGE_DEMO=true), where it is scheduled every night.
 */
#[Description('Build the demo newsroom, Gazeta Deltei (into an empty install, or --reset on the demo site)')]
#[Signature('newsforge:demo {--reset : Wipe the database and build it again (demo install only)}')]
final class DemoNewsroomCommand extends Command
{
    public function handle(): int
    {
        if ($this->option('reset')) {
            if (config('newsforge.demo.install') !== true) {
                $this->components->error('--reset wipes the database: it runs only on the demo install (NEWSFORGE_DEMO=true).');

                return self::FAILURE;
            }

            $this->call('migrate:fresh', ['--force' => true, '--seed' => true]);
            // The settings start over: the main edition is the app's locale again.
            app()->forgetScopedInstances();
            app()->forgetInstance(Editions::class);
        } elseif (Article::query()->exists() || Category::query()->exists()) {
            $this->components->error('This newsroom already has stories or sections. The demo is built only into an empty install.');

            return self::FAILURE;
        }

        $accounts = resolve(DemoAccounts::class);

        // The demo install's shared owner and reader, printed on every page (no roles before permissions sync).
        if ($accounts->enabled()) {
            $accounts->ensure();
        }

        // The owner signs the stories' revisions when there is one (no roles yet on a bare database).
        $owner = rescue(static fn (): mixed => User::query()->role(SystemRole::Owner->value)->value('id'), null, report: false);
        $built = resolve(GazetaDeltei::class)->build(is_numeric($owner) ? (int) $owner : null);

        $this->components->info(sprintf('Gazeta Deltei is ready: %d stories, %d pages, %d authors, %d listings, %d planning items.', $built['articles'], $built['pages'], $built['authors'], $built['listings'], $built['planning']));

        return self::SUCCESS;
    }
}
