<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Contracts;

use App\Modules\Taxonomy\Data\MediaTopic;

/**
 * The IPTC Media Topics vocabulary (PLAN › IPTC Media Topics): the subject
 * codes news agencies exchange. Categories carry one, stories add their own;
 * structured data, the API and syndication feeds give them out.
 */
interface MediaTopics
{
    /** The concept URI prefix; a topic's URI is this plus its code. */
    public const string SCHEME = 'http://cv.iptc.org/newscodes/mediatopic/';

    /** @return list<MediaTopic> every current topic, in tree order */
    public function all(?string $locale = null): array;

    public function find(string $code, ?string $locale = null): ?MediaTopic;

    /**
     * @param  list<string>  $codes
     * @return list<MediaTopic> the known ones, in the order given, without repeats
     */
    public function many(array $codes, ?string $locale = null): array;

    /**
     * The code in what a person typed or picked: "medtop:20000574",
     * "20000574" or "medtop:20000574 elections". Null when empty or unknown.
     */
    public function parse(?string $input): ?string;

    /** The text a form shows for a stored code: "medtop:20000574 elections". */
    public function display(?string $code, ?string $locale = null): string;
}
