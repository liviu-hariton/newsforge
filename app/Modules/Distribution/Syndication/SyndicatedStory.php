<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Syndication;

use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Content\Data\ArticleText;
use App\Modules\Media\Data\MediaData;
use App\Modules\Taxonomy\Data\MediaTopic;

/** One story of a partner feed, with everything its ninjs or RSS item needs. */
final readonly class SyndicatedStory
{
    /**
     * @param  list<MediaTopic>  $subjects
     * @param  list<string>  $tags
     */
    public function __construct(
        public ArticleSummary $story,
        public ArticleText $text,
        public array $subjects,
        public array $tags,
        public ?string $section,
        public ?MediaData $image,
        public string $copyrightHolder,
    ) {}
}
