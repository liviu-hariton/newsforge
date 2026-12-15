<?php

declare(strict_types=1);

namespace App\Modules\Storylines\Actions;

use App\Modules\Storylines\Models\Storyline;
use Illuminate\Support\Str;

/** Creates or changes a storyline; a new slug keeps the old one as a redirect. */
final readonly class SaveStoryline
{
    /** @param  array{title: string, slug: string|null, summary: string|null, status: string, locale: string}  $data */
    public function handle(Storyline $storyline, array $data, ?int $userId = null): Storyline
    {
        $slug = $this->unique(Str::slug($data['slug'] ?? '') ?: Str::slug($data['title']) ?: 'cronologie', $data['locale'], $storyline->exists ? $storyline->id : null);

        if ($storyline->exists && $storyline->slug !== $slug && $storyline->locale === $data['locale']) {
            $storyline->previous_slugs = array_values(array_unique([...$storyline->previous_slugs, $storyline->slug]));
        }

        $storyline->fill([
            'title' => $data['title'],
            'slug' => $slug,
            'summary' => $data['summary'],
            'status' => $data['status'],
            'locale' => $data['locale'],
        ]);

        if (! $storyline->exists) {
            $storyline->created_by = $userId;
            $storyline->previous_slugs = [];
        }

        $storyline->save();

        return $storyline;
    }

    private function unique(string $slug, string $locale, ?int $except): string
    {
        $slug = Str::limit($slug, 170, '');
        $candidate = $slug;

        for ($n = 2; $this->taken($candidate, $locale, $except); $n++) {
            $candidate = $slug.'-'.$n;
        }

        return $candidate;
    }

    private function taken(string $slug, string $locale, ?int $except): bool
    {
        $query = Storyline::query()->where('locale', $locale)->where('slug', $slug);

        if ($except !== null) {
            $query->whereKeyNot($except);
        }

        return $query->exists();
    }
}
