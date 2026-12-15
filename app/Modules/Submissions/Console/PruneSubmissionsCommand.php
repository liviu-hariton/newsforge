<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Console;

use App\Modules\Submissions\Actions\DeleteSubmission;
use App\Modules\Submissions\Models\Submission;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Deletes submissions the newsroom did not take (new or declined) after 180 days, with their files. */
#[Description('Delete reader submissions not taken after 180 days')]
#[Signature('submissions:prune')]
final class PruneSubmissionsCommand extends Command
{
    public const int DAYS = 180;

    public function handle(DeleteSubmission $delete): int
    {
        $count = 0;

        foreach (Submission::query()->whereIn('status', ['new', 'rejected'])->where('created_at', '<', now()->subDays(self::DAYS))->get() as $submission) {
            $delete->handle($submission);
            $count++;
        }

        $this->info($count.' submissions deleted');

        return self::SUCCESS;
    }
}
