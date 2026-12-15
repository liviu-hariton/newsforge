<?php

declare(strict_types=1);

namespace App\Modules\Social\Contracts;

use App\Modules\Social\Data\SocialMessage;
use App\Modules\Social\Data\SocialReceipt;
use RuntimeException;

/** A social account the newsroom posts its stories to (Settings → Integrations → Social). */
interface SocialNetwork
{
    /** @throws RuntimeException with the network's reason when it refuses */
    public function post(SocialMessage $message): SocialReceipt;

    /** Takes a post down again (the story was unpublished). */
    public function delete(string $remoteId): void;
}
