<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Library;

use App\Modules\Podcasts\Contracts\PodcastPages;
use App\Modules\Podcasts\Data\PodcastPage;
use App\Modules\Podcasts\Models\Podcast;

final readonly class DatabasePodcastPages implements PodcastPages
{
    public function published(string $locale): array
    {
        $pages = [];

        foreach (Podcast::query()->live()->where('language', $locale)->whereHas('published')->get() as $podcast) {
            $episodes = $podcast->published()->limit(1000)->get();
            $pages[] = new PodcastPage($podcast->url(), $episodes->first()->published_at ?? $podcast->updated_at, array_values(array_filter([$podcast->coverUrl()])));

            foreach ($episodes as $episode) {
                $episode->setRelation('podcast', $podcast);
                $pages[] = new PodcastPage($episode->url(), $episode->updated_at);
            }
        }

        return $pages;
    }
}
