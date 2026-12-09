<?php

declare(strict_types=1);

namespace App\Modules\Api\Data;

use Illuminate\Support\Str;

/**
 * What an API resource is: its key (snake_case: the scope name and the lang
 * key api.resources.{key}), its fields and list filters, the operations it
 * offers (list, show, create, update) and the sort orders its lists accept,
 * the first being the default. Extra scopes are its own, beyond read and
 * write (articles: full_text).
 */
final readonly class ResourceSpec
{
    public const array OPERATIONS = ['list', 'show', 'create', 'update'];

    /**
     * @param  list<Field>  $fields
     * @param  list<Field>  $filters
     * @param  list<string>  $operations
     * @param  list<string>  $sorts  e.g. "-published_at" (newest first), "id"
     * @param  list<string>  $scopes  extra scopes, without the key
     */
    public function __construct(
        public string $key,
        public array $fields,
        public array $filters = [],
        public array $operations = ['list', 'show'],
        public array $sorts = ['id'],
        public array $scopes = [],
        /** Where it sits in the reference. */
        public int $order = 100,
    ) {}

    /** The URL segment: the key in kebab-case. */
    public function path(): string
    {
        return Str::replace('_', '-', $this->key);
    }

    public function writes(): bool
    {
        return array_intersect($this->operations, ['create', 'update']) !== [];
    }

    /** @return array<string, Field> */
    public function writableFields(): array
    {
        $writable = [];

        foreach ($this->fields as $field) {
            if ($field->writable) {
                $writable[$field->name] = $field;
            }
        }

        return $writable;
    }

    /** Whether the writable fields include an upload (the body is then multipart/form-data). */
    public function uploads(): bool
    {
        return array_any($this->fields, fn (Field $field): bool => $field->writable && $field->type === 'file');
    }

    /** The lang key of one of its texts. */
    public function text(string $key): string
    {
        return 'api.resources.'.$this->key.'.'.$key;
    }
}
