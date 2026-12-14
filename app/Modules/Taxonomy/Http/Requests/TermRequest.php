<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Http\Requests;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\MediaTopics;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use App\Modules\Taxonomy\Models\Topic;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * A category, tag or topic form: texts per edition, and an address per
 * edition that must be free and not reserved.
 */
final class TermRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $editions = resolve(Editions::class);
        $name = $this->nameField();
        $rules = [
            $name => ['required', 'array'],
            $name.'.'.$editions->default() => ['required', 'string', 'max:120'],
            $name.'.*' => ['nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'array'],
            'slug.*' => ['nullable', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'description' => ['nullable', 'array'],
            'description.*' => ['nullable', 'string', 'max:5000'],
            'seo_title' => ['nullable', 'array'],
            'seo_title.*' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'array'],
            'seo_description.*' => ['nullable', 'string', 'max:170'],
        ];

        if ($this->type() === Category::TYPE) {
            $rules += [
                'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
                'position' => ['nullable', 'integer', 'min:-9999', 'max:9999'],
                'is_active' => ['boolean'],
                'media_topic' => ['nullable', 'string', 'max:300', static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && trim($value) !== '' && resolve(MediaTopics::class)->parse($value) === null) {
                        $fail(__('taxonomy.media_topic_unknown'));
                    }
                }],
            ];
        }

        if ($this->type() === Topic::TYPE) {
            $rules += ['is_series' => ['boolean'], 'is_active' => ['boolean']];
        }

        return $rules;
    }

    /** @return list<Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $slugs = resolve(SlugRegistry::class);
            $term = $this->term();
            $id = $term?->getKey();

            foreach (resolve(Editions::class)->enabled() as $locale) {
                $typed = $this->input('slug.'.$locale);
                $name = $this->input($this->nameField().'.'.$locale);
                $current = $term instanceof Model && method_exists($term, 'getTranslation') ? $term->getTranslation('slug', $locale, false) : null;
                $segment = is_string($typed) && $typed !== '' ? $typed : (is_string($current) && $current !== '' ? $current : (is_string($name) ? Str::slug($name) : ''));

                // Generated addresses get a free "-2" variant on save; typed ones must be free now.
                if ($segment === '' || (! is_string($typed) || $typed === '') && $this->type() !== Category::TYPE) {
                    continue;
                }

                $path = $this->parentPath($locale).$segment;

                if (! $slugs->isAvailable($locale, $path, $this->type(), is_int($id) ? $id : null)) {
                    $validator->errors()->add('slug.'.$locale, __('taxonomy.slug_taken', ['path' => '/'.$path]));
                }
            }
        }];
    }

    /** The term being edited, or null on create. */
    public function term(): ?Model
    {
        foreach (['category', 'tag', 'topic'] as $parameter) {
            $term = $this->route($parameter);

            if ($term instanceof Model) {
                return $term;
            }
        }

        return null;
    }

    /**
     * The validated texts in the shape the Save actions take.
     *
     * @return array<string, mixed>
     */
    public function termData(): array
    {
        $data = [];

        foreach ([$this->nameField(), 'slug', 'description', 'seo_title', 'seo_description'] as $field) {
            $values = $this->input($field, []);
            $data[$field] = is_array($values) ? array_map(static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null, $values) : [];
        }

        if ($this->type() === Category::TYPE) {
            $data['parent_id'] = $this->filled('parent_id') ? $this->integer('parent_id') : null;
            $data['position'] = $this->integer('position');
            $data['is_active'] = $this->boolean('is_active');
            $data['media_topic'] = resolve(MediaTopics::class)->parse($this->string('media_topic')->value());
        }

        if ($this->type() === Topic::TYPE) {
            $data['is_series'] = $this->boolean('is_series');
            $data['is_active'] = $this->boolean('is_active');
        }

        return $data;
    }

    private function type(): string
    {
        return match (true) {
            $this->routeIs('admin.taxonomy.categories.*') => Category::TYPE,
            $this->routeIs('admin.taxonomy.topics.*') => Topic::TYPE,
            default => Tag::TYPE,
        };
    }

    private function nameField(): string
    {
        return $this->type() === Topic::TYPE ? 'title' : 'name';
    }

    private function parentPath(string $locale): string
    {
        if ($this->type() !== Category::TYPE || ! $this->filled('parent_id')) {
            return '';
        }

        $path = resolve(SlugRegistry::class)->currentPath(Category::TYPE, $this->integer('parent_id'), $locale);

        return $path === null ? '' : $path.'/';
    }
}
