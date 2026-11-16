<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Actions;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Models\Tag;
use App\Modules\Taxonomy\Models\Topic;
use Illuminate\Database\ConnectionInterface;

/**
 * Creates or changes a tag or a topic in every edition and claims its flat
 * address ("/alegeri-2028") in each edition where it has a name.
 */
final readonly class SaveTerm
{
    public function __construct(private ConnectionInterface $db, private ClaimSlug $claim, private Editions $editions) {}

    /**
     * @param  array<string, mixed>  $data  translatable fields as [locale => value], plus is_series / is_active for topics
     */
    public function handle(Tag|Topic $term, array $data): Tag|Topic
    {
        return $this->db->transaction(function () use ($term, $data): Tag|Topic {
            $nameField = $term instanceof Topic ? 'title' : 'name';
            Translations::fill($term, $data, [$nameField, 'description', 'seo_title', 'seo_description'], $nameField);

            if ($term instanceof Topic) {
                $term->is_series = (bool) ($data['is_series'] ?? false);
                $term->is_active = (bool) ($data['is_active'] ?? true);
            }

            $term->save();
            $type = $term instanceof Topic ? Topic::TYPE : Tag::TYPE;

            foreach ($this->editions->enabled() as $locale) {
                $segment = $term->getTranslation('slug', $locale, false);

                if (is_string($segment) && $segment !== '') {
                    $claimed = $this->claim->handle($type, $term->id, $locale, $segment, generated: ! is_string(data_get($data, 'slug.'.$locale)) || data_get($data, 'slug.'.$locale) === '');
                    $term->setTranslation('slug', $locale, $claimed);
                }
            }

            $term->saveQuietly();

            return $term;
        });
    }
}
