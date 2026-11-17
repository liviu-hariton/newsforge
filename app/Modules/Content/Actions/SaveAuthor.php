<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Models\Author;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Support\Romanian;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;

/**
 * Creates or changes a byline and claims its page in every edition:
 * /autor/{slug} in Romanian, /author/{slug} otherwise.
 */
final readonly class SaveAuthor
{
    public const array PREFIXES = ['ro' => 'autor', 'en' => 'author'];

    public function __construct(private ConnectionInterface $db, private SlugRegistry $slugs, private Editions $editions) {}

    /**
     * @param  array{name: string, slug?: string|null, user_id?: int|null, email?: string|null, photo_media_id?: int|null, profiles?: list<string>, is_active?: bool, job_title?: array<string, string|null>, bio?: array<string, string|null>, expertise?: array<string, string|null>}  $data
     */
    public function handle(Author $author, array $data): Author
    {
        return $this->db->transaction(function () use ($author, $data): Author {
            $author->fill([
                'name' => Romanian::commas(trim($data['name'])),
                'user_id' => $data['user_id'] ?? null,
                'email' => $data['email'] ?? null,
                'photo_media_id' => $data['photo_media_id'] ?? null,
                'profiles' => array_values(array_filter($data['profiles'] ?? [])) ?: null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            foreach (['job_title', 'bio', 'expertise'] as $field) {
                foreach ($data[$field] ?? [] as $locale => $value) {
                    is_string($value) && $value !== '' ? $author->setTranslation($field, $locale, Romanian::commas($value)) : $author->forgetTranslation($field, $locale);
                }
            }

            $slug = Str::slug((string) ($data['slug'] ?? '')) ?: ($author->slug ?? '') ?: Str::slug($author->name);
            $base = $slug;
            $n = 2;

            while (Author::query()->where('slug', $slug)->whereKeyNot($author->id)->exists()) {
                $slug = $base.'-'.$n++;
            }

            $author->slug = $slug;
            $author->save();

            foreach ($this->editions->enabled() as $locale) {
                $this->slugs->claim(Author::TYPE, $author->id, $locale, (self::PREFIXES[$locale] ?? 'author').'/'.$author->slug, underReserved: true);
            }

            return $author;
        });
    }
}
