<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Contracts;

/**
 * Which AI crawlers may read the site (PLAN › AI crawler policy), for the
 * install wizard's choice. Search engines are always welcome; the TDM
 * reservation follows the training choice.
 */
interface CrawlerPolicy
{
    public function searchBots(): bool;

    public function trainingBots(): bool;

    public function tdmPolicyUrl(): ?string;

    public function choose(bool $searchBots, bool $trainingBots, ?string $tdmPolicyUrl): void;
}
