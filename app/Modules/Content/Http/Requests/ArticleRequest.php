<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Requests;

use App\Models\User;
use App\Modules\Content\Data\Genre;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Support\ArticleRules;
use App\Modules\Content\Support\KeyPointList;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\MediaTopics;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class ArticleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'headline' => ['required', 'string', 'max:300'],
            'subheadline' => ['nullable', 'string', 'max:300'],
            'standfirst' => ['nullable', 'string', 'max:1000'],
            'key_points' => ['nullable', 'string', 'max:1500'],
            'body' => ['nullable', 'json'],
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'genre' => ['required', Rule::in(Genre::values())],
            'genre_data' => ['nullable', 'array'],
            'genre_data.*' => ['nullable'],
            'genre_data.rating' => ['nullable', 'numeric', 'between:0,5'],
            'genre_data.sponsor_name' => [Rule::requiredIf($this->input('genre') === Genre::Sponsored->value), 'nullable', 'string', 'max:200'],
            'genre_data.sponsor_url' => ['nullable', 'url', 'max:500'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'lead_media_id' => ['nullable', 'integer', 'exists:media_items,id'],
            'tags' => ['nullable', 'string', 'max:2000'],
            'topic_ids' => ['nullable', 'array'],
            'topic_ids.*' => ['integer', 'exists:topics,id'],
            'author_ids' => ['nullable', 'array'],
            'author_ids.*' => ['integer', 'exists:authors,id'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:170'],
            'social_title' => ['nullable', 'string', 'max:120'],
            'social_description' => ['nullable', 'string', 'max:300'],
            'media_topics' => ['nullable', 'array', 'max:3'],
            'media_topics.*' => ['nullable', 'string', 'max:300', static function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && trim($value) !== '' && resolve(MediaTopics::class)->parse($value) === null) {
                    $fail(__('taxonomy.media_topic_unknown'));
                }
            }],
            'is_premium' => ['boolean'],
            'locale' => ['nullable', Rule::in(resolve(Editions::class)->enabled())],
            'publish_at' => ['nullable', 'date'],
            'is_embargo' => ['boolean'],
            'unpublish_at' => ['nullable', 'date', 'after:now'],
        ];
    }

    /** @return list<Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $article = $this->route('article');
            $article = $article instanceof Article ? $article : null;
            $slug = $this->filled('slug') ? $this->string('slug')->value() : ($article?->slug ?: Str::slug($this->string('headline')->value()));
            $locale = $article instanceof Article ? $article->locale : ($this->filled('locale') ? $this->string('locale')->value() : resolve(Editions::class)->default());

            if ($slug !== '' && ! resolve(SlugRegistry::class)->isAvailable($locale, $slug, Article::TYPE, $article?->id)) {
                $validator->errors()->add('slug', __('content.articles.slug_taken', ['path' => '/'.$slug]));
            }
        }];
    }

    /**
     * @return array{headline: string, subheadline: string|null, standfirst: string|null, key_points: list<string>, body: array<mixed>|null, slug: string|null, genre: string, genre_data: array<string, mixed>, category_id: int|null, lead_media_id: int|null, tags: list<string>, topic_ids: list<int>, author_ids: list<int>, seo_title: string|null, seo_description: string|null, social_title: string|null, social_description: string|null, media_topics: list<string>, is_premium: bool, is_embargo?: bool, unpublish_at?: string|null, locale: string}
     */
    public function article(): array
    {
        $optional = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->trim()->value() : null;
        $body = $this->filled('body') ? json_decode($this->string('body')->value(), true) : null;
        $ints = fn (string $key): array => array_values(array_filter(array_map(static fn (mixed $v): ?int => is_numeric($v) ? (int) $v : null, (array) $this->input($key, []))));
        $genreData = [];

        foreach ((array) $this->input('genre_data', []) as $key => $value) {
            if (is_string($value) && trim($value) !== '') {
                $genreData[(string) $key] = trim($value);
            }
        }

        return [
            'headline' => $this->string('headline')->trim()->value(),
            'subheadline' => $optional('subheadline'),
            'standfirst' => $optional('standfirst'),
            'key_points' => KeyPointList::parse($this->string('key_points')->value()),
            'body' => is_array($body) ? $body : null,
            'slug' => $optional('slug'),
            'genre' => $this->string('genre')->value(),
            'genre_data' => $genreData,
            'category_id' => $this->filled('category_id') ? $this->integer('category_id') : null,
            'lead_media_id' => $this->filled('lead_media_id') ? $this->integer('lead_media_id') : null,
            'tags' => array_values(array_filter(array_map(trim(...), explode(',', $this->string('tags')->value())))),
            'topic_ids' => $ints('topic_ids'),
            'author_ids' => $ints('author_ids'),
            'seo_title' => $optional('seo_title'),
            'seo_description' => $optional('seo_description'),
            'social_title' => $optional('social_title'),
            'social_description' => $optional('social_description'),
            'media_topics' => $this->mediaTopics(),
            'is_premium' => $this->boolean('is_premium'),
            'locale' => $this->filled('locale') ? $this->string('locale')->value() : resolve(Editions::class)->default(),
            ...$this->rightful(),
        ];
    }

    /**
     * The story's own IPTC Media Topic codes, as picked (repeats and blanks dropped).
     *
     * @return list<string>
     */
    private function mediaTopics(): array
    {
        $topics = resolve(MediaTopics::class);
        $input = $this->input('media_topics', []);

        return array_values(array_unique(array_filter(array_map(static fn (mixed $value): ?string => is_string($value) ? $topics->parse($value) : null, is_array($input) ? $input : []))));
    }

    /**
     * The embargo flag counts only when sent by someone who may publish the
     * story, the take-down time only from someone who may unpublish it. Absent
     * keys leave the stored values alone.
     *
     * @return array{is_embargo?: bool, unpublish_at?: string|null}
     */
    private function rightful(): array
    {
        $user = $this->user();
        $article = $this->route('article');

        if (! $user instanceof User) {
            return [];
        }

        $canPublish = $article instanceof Article ? ArticleRules::canPublish($user, $article) : $user->can('content.publish');
        $canUnpublish = $article instanceof Article ? ArticleRules::canUnpublish($user, $article) : $user->can('content.unpublish');
        $fields = [];

        if ($canPublish && $this->has('is_embargo')) {
            $fields['is_embargo'] = $this->boolean('is_embargo');
        }

        if ($canUnpublish && $this->has('unpublish_at')) {
            $fields['unpublish_at'] = $this->filled('unpublish_at') ? $this->string('unpublish_at')->value() : null;
        }

        return $fields;
    }
}
