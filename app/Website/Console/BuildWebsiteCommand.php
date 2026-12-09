<?php

declare(strict_types=1);

namespace App\Website\Console;

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Content\Models\Article;
use App\Modules\Taxonomy\Models\Category;
use App\Website\Content\WebsiteBuilder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Writes newsforge.eu's first content (App\Website\Content) into the project website's empty
 * install. Runs once: afterwards the site is edited in the admin like any newsroom.
 */
#[Description('Build newsforge.eu’s first content into an empty install (the project website only)')]
#[Signature('website:build')]
final class BuildWebsiteCommand extends Command
{
    public function handle(WebsiteBuilder $website): int
    {
        if (! config()->boolean('newsforge.website.enabled')) {
            $this->components->error('This is not the project website: set NEWSFORGE_WEBSITE=true on newsforge.eu only.');

            return self::FAILURE;
        }

        if (Article::query()->exists() || Category::query()->exists()) {
            $this->components->error('This install already has stories or sections. The website’s content is built only into an empty install.');

            return self::FAILURE;
        }

        // The owner signs the stories' revisions when there is one.
        $owner = rescue(static fn (): mixed => User::query()->role(SystemRole::Owner->value)->value('id'), null, report: false);
        $built = $website->build(is_numeric($owner) ? (int) $owner : null);

        $this->components->info(sprintf('newsforge.eu is ready: %d stories in two editions, %d pages.', $built['articles'], $built['pages']));

        return self::SUCCESS;
    }
}
