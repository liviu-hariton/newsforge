<?php

declare(strict_types=1);

namespace App\Modules\Membership\Console;

use App\Modules\Membership\Engine\Donations;
use App\Modules\Membership\Models\Donation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Every hour: monthly gifts whose month is over are charged on the saved card (or stopped). */
#[Description('Charge monthly donations that are due')]
#[Signature('donations:renew')]
final class RenewDonationsCommand extends Command
{
    public function handle(Donations $donations): int
    {
        $due = Donation::query()->where('status', 'active')->where('frequency', 'monthly')->where('next_charge_at', '<=', now())->oldest('next_charge_at')->limit(500)->get();

        foreach ($due as $donation) {
            $donations->renew($donation);
        }

        $this->info(sprintf('%d monthly donation(s) handled.', $due->count()));

        return self::SUCCESS;
    }
}
