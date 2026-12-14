<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Data;

/** An IPTC Media Topic in one language (English where the vocabulary has no translation). */
final readonly class MediaTopic
{
    public function __construct(
        /** Eight digits, e.g. 20000574. */
        public string $code,
        public string $label,
        public int $depth,
        public ?string $parentCode,
        /** The labels from the top level down to this one. */
        public string $path,
    ) {}

    /** The NewsML-G2 / ninjs form: medtop:20000574. */
    public function qcode(): string
    {
        return 'medtop:'.$this->code;
    }

    public function uri(): string
    {
        return 'http://cv.iptc.org/newscodes/mediatopic/'.$this->code;
    }
}
