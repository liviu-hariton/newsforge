<?php

declare(strict_types=1);

namespace App\Modules\Social\Data;

/** The network's answer: the post's id there (to delete it later) and its address, when the network gives one. */
final readonly class SocialReceipt
{
    public function __construct(public string $id, public ?string $url = null) {}
}
