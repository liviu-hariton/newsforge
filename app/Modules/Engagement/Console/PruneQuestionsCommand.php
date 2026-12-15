<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Console;

use App\Modules\Engagement\Models\ReaderQuestion;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Keeps readers' addresses only as long as needed: erased after 180 days
 * whatever happened; set-aside questions are deleted then too.
 */
#[Description('Erase readers’ addresses on questions older than 180 days and delete set-aside ones')]
#[Signature('questions:prune')]
final class PruneQuestionsCommand extends Command
{
    public const int DAYS = 180;

    public function handle(): int
    {
        $before = now()->subDays(self::DAYS);
        $erased = ReaderQuestion::query()->whereNotNull('email')->where('created_at', '<', $before)->update(['email' => null]);
        $deleted = ReaderQuestion::query()->where('status', 'dismissed')->where('created_at', '<', $before)->delete();
        $this->info($erased.' addresses erased, '.(is_int($deleted) ? $deleted : 0).' questions deleted');

        return self::SUCCESS;
    }
}
