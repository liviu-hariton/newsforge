<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * How the newsroom is found (PLAN › SEO & AI discoverability): which AI
 * crawlers may read the site, the text-and-data-mining reservation (which
 * follows the training choice unless set otherwise), IndexNow and the
 * Google Preferred Sources button.
 */
final class DistributionSettings extends Settings
{
    /** AI search and answer assistants that cite and link the newsroom. */
    public bool $search_bots = true;

    /** Crawlers that collect pages to train models. */
    public bool $training_bots = false;

    /** URL of the newsroom's TDM licensing policy, if any (TDMRep tdm-policy). */
    public ?string $tdm_policy_url = null;

    public bool $indexnow = true;

    public ?string $indexnow_key = null;

    public bool $preferred_sources = true;

    public static function group(): string
    {
        return 'distribution';
    }

    /** Text and data mining is reserved whenever training crawlers are refused. */
    public function tdmReserved(): bool
    {
        return ! $this->training_bots;
    }
}
