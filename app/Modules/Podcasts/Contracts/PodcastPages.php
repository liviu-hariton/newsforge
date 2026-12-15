<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Contracts;

use App\Modules\Podcasts\Data\PodcastPage;

/** The public podcast pages, for the sitemaps. */
interface PodcastPages
{
    /** @return list<PodcastPage> live shows and their published episodes in that language */
    public function published(string $locale): array;
}
