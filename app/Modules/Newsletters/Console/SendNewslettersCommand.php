<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Console;

use App\Modules\Newsletters\Actions\BuildDigest;
use App\Modules\Newsletters\Actions\StartSending;
use App\Modules\Newsletters\Models\Issue;
use App\Modules\Newsletters\Models\NewsletterList;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Every minute: puts together the digests that are due, then starts sending every issue whose time has come. */
#[Description('Build due digests and start sending due newsletter issues')]
#[Signature('newsletters:send')]
final class SendNewslettersCommand extends Command
{
    public function handle(BuildDigest $digests, StartSending $sending): int
    {
        $now = CarbonImmutable::now();
        $built = 0;

        foreach (NewsletterList::query()->where('kind', 'digest')->whereNull('archived_at')->get() as $list) {
            $built += $digests->handle($list, $now) instanceof Issue ? 1 : 0;
        }

        $due = Issue::query()->where('status', 'scheduled')->where('scheduled_at', '<=', $now)->oldest('scheduled_at')->get();

        foreach ($due as $issue) {
            $sending->handle($issue);
        }

        $this->info(sprintf('%d digest(s) built, %d issue(s) started.', $built, $due->count()));

        return self::SUCCESS;
    }
}
