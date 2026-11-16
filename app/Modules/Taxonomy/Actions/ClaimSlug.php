<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Actions;

use App\Modules\Taxonomy\Contracts\SlugRegistry;
use Illuminate\Support\Str;

/**
 * A free path for a record: the one asked for, or, when it was generated from
 * a name and is taken, the first free "-2", "-3"… variant.
 */
final readonly class ClaimSlug
{
    public function __construct(private SlugRegistry $slugs) {}

    /**
     * @param  string  $prefix  parent path for nested categories, e.g. "sport"
     * @return string the segment claimed
     */
    public function handle(string $type, int $id, string $locale, string $segment, string $prefix = '', bool $generated = true): string
    {
        $segment = Str::slug($segment) ?: $type.'-'.$id;
        $candidate = $segment;
        $n = 2;

        while ($generated && ! $this->slugs->isAvailable($locale, $this->join($prefix, $candidate), $type, $id)) {
            $candidate = $segment.'-'.$n++;
        }

        $this->slugs->claim($type, $id, $locale, $this->join($prefix, $candidate));

        return $candidate;
    }

    private function join(string $prefix, string $segment): string
    {
        return $prefix === '' ? $segment : $prefix.'/'.$segment;
    }
}
