<?php

declare(strict_types=1);

namespace App\Modules\Wire\Console;

use App\Modules\Wire\Models\WireItem;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Deletes wire items older than 30 days, except those a story was written from. */
#[Description('Delete wire items older than 30 days that no story was written from')]
#[Signature('wire:prune')]
final class PruneWireCommand extends Command
{
    public const int DAYS = 30;

    public function handle(): int
    {
        $deleted = WireItem::query()->where('status', '!=', WireItem::USED)->whereNull('article_id')->where('created_at', '<', now()->subDays(self::DAYS))->delete();
        $this->info((is_int($deleted) ? $deleted : 0).' items deleted');

        return self::SUCCESS;
    }
}
