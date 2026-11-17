<?php

declare(strict_types=1);

namespace App\Modules\Tips\Console;

use App\Modules\Tips\Actions\DeleteTip;
use App\Modules\Tips\Models\Tip;
use App\Modules\Tips\Settings\TipSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Delete tips older than the retention period, with their files')]
#[Signature('tips:purge')]
final class PurgeTipsCommand extends Command
{
    public function handle(TipSettings $settings, DeleteTip $delete): int
    {
        $count = 0;

        foreach (Tip::query()->where('created_at', '<', now()->subDays(max(1, $settings->retention_days)))->cursor() as $tip) {
            $delete->handle($tip);
            $count++;
        }

        $this->components->info(sprintf('%d tip(s) deleted.', $count));

        return self::SUCCESS;
    }
}
