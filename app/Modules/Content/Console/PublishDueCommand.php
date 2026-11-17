<?php

declare(strict_types=1);

namespace App\Modules\Content\Console;

use App\Modules\Content\Actions\PublishDueArticles;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Publish the scheduled stories whose time has come')]
#[Signature('content:publish-due')]
final class PublishDueCommand extends Command
{
    public function handle(PublishDueArticles $publish): int
    {
        $this->components->info(sprintf('%d story(ies) published.', $publish->handle()));

        return self::SUCCESS;
    }
}
