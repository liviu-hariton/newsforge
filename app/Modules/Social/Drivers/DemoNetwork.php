<?php

declare(strict_types=1);

namespace App\Modules\Social\Drivers;

use App\Modules\Social\Contracts\SocialNetwork;
use App\Modules\Social\Data\SocialMessage;
use App\Modules\Social\Data\SocialReceipt;
use Illuminate\Support\Str;

/** The demo site's account: answers like a network and sends nothing anywhere. */
final readonly class DemoNetwork implements SocialNetwork
{
    public const string KEY = 'demo';

    public function post(SocialMessage $message): SocialReceipt
    {
        return new SocialReceipt('demo-'.Str::lower(Str::random(12)));
    }

    public function delete(string $remoteId): void {}
}
