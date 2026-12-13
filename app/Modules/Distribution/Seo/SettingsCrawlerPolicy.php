<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Seo;

use App\Modules\Distribution\Contracts\CrawlerPolicy;
use App\Modules\Distribution\Settings\DistributionSettings;
use Illuminate\Contracts\Cache\Repository as Cache;

final readonly class SettingsCrawlerPolicy implements CrawlerPolicy
{
    public function __construct(private DistributionSettings $settings, private Cache $cache) {}

    public function searchBots(): bool
    {
        return $this->settings->search_bots;
    }

    public function trainingBots(): bool
    {
        return $this->settings->training_bots;
    }

    public function tdmPolicyUrl(): ?string
    {
        return $this->settings->tdm_policy_url;
    }

    public function choose(bool $searchBots, bool $trainingBots, ?string $tdmPolicyUrl): void
    {
        $this->settings->search_bots = $searchBots;
        $this->settings->training_bots = $trainingBots;
        $this->settings->tdm_policy_url = $tdmPolicyUrl;
        $this->settings->indexnow_key ??= bin2hex(random_bytes(16));
        $this->settings->save();

        $this->cache->forget('sitemap:index');
    }
}
