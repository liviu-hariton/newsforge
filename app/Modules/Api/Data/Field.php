<?php

declare(strict_types=1);

namespace App\Modules\Api\Data;

use Illuminate\Validation\Rule;

/**
 * One field or list filter of an API resource. The same definition gives the
 * request rules and the OpenAPI schema; its description is the lang line
 * api.resources.{resource}.fields.{name} (filters: .filters.{name}).
 *
 * Types: string, text, integer, boolean, datetime (ISO 8601), enum, object,
 * strings (a list of strings), integers (a list of ids), objects (a list of
 * objects), file (an upload).
 */
final readonly class Field
{
    /**
     * @param  list<string>  $enum
     * @param  list<mixed>  $rules  extra Laravel rules
     */
    public function __construct(
        public string $name,
        public string $type,
        public bool $writable = false,
        public bool $required = false,
        public bool $nullable = false,
        public ?int $max = null,
        public array $enum = [],
        public mixed $example = null,
        public array $rules = [],
        /** Sent, never shown back (an upload's file). */
        public bool $writeOnly = false,
    ) {}

    public static function make(string $name, string $type): self
    {
        return new self($name, $type);
    }

    /** Can be sent on create and update (read-only otherwise); required: must be sent on create. */
    public function writable(bool $required = false): self
    {
        return clone ($this, ['writable' => true, 'required' => $required]);
    }

    /** Writable, and never in a record the API shows. */
    public function writeOnly(bool $required = false): self
    {
        return clone ($this, ['writable' => true, 'required' => $required, 'writeOnly' => true]);
    }

    public function nullable(): self
    {
        return clone ($this, ['nullable' => true]);
    }

    public function max(int $max): self
    {
        return clone ($this, ['max' => $max]);
    }

    /** @param  list<string>  $values */
    public function enum(array $values): self
    {
        return clone ($this, ['enum' => array_values($values)]);
    }

    public function example(mixed $example): self
    {
        return clone ($this, ['example' => $example]);
    }

    /** @param  list<mixed>  $rules */
    public function rules(array $rules): self
    {
        return clone ($this, ['rules' => [...$this->rules, ...$rules]]);
    }

    /**
     * The request rules: for a body field (creating: required ones must be there), or for a filter.
     *
     * @return array<string, list<mixed>> field (and its items) => rules
     */
    public function validation(bool $creating = false): array
    {
        $rules = [$creating && $this->required ? 'required' : 'sometimes'];

        if ($this->nullable) {
            $rules[] = 'nullable';
        }

        $max = $this->max !== null ? ['max:'.$this->max] : [];
        $own = [$this->name => [...$rules, ...match ($this->type) {
            'string', 'text' => ['string', ...$max],
            'integer' => ['integer', 'min:1'],
            'boolean' => ['boolean'],
            'datetime' => ['date'],
            'enum' => ['string', Rule::in($this->enum)],
            'strings', 'integers' => ['array', ...$max],
            'object', 'objects' => ['array'],
            'file' => ['file', ...$max],
            default => [],
        }, ...$this->rules]];

        return match ($this->type) {
            'strings' => [...$own, $this->name.'.*' => ['string', 'max:200']],
            'integers' => [...$own, $this->name.'.*' => ['integer', 'min:1']],
            default => $own,
        };
    }

    /**
     * The OpenAPI schema of this field.
     *
     * @return array<string, mixed>
     */
    public function schema(string $description): array
    {
        $schema = match ($this->type) {
            'integer' => ['type' => 'integer'],
            'boolean' => ['type' => 'boolean'],
            'datetime' => ['type' => 'string', 'format' => 'date-time'],
            'enum' => ['type' => 'string', 'enum' => $this->enum],
            'strings' => ['type' => 'array', 'items' => ['type' => 'string']],
            'integers' => ['type' => 'array', 'items' => ['type' => 'integer']],
            'object' => ['type' => 'object'],
            'objects' => ['type' => 'array', 'items' => ['type' => 'object']],
            'file' => ['type' => 'string', 'format' => 'binary'],
            default => ['type' => 'string'],
        };

        if ($this->nullable) {
            $schema['type'] = [$schema['type'], 'null'];
        }

        if ($this->max !== null && in_array($this->type, ['string', 'text'], true)) {
            $schema['maxLength'] = $this->max;
        }

        if (! $this->writable) {
            $schema['readOnly'] = true;
        }

        if ($this->writeOnly) {
            $schema['writeOnly'] = true;
        }

        if ($this->example !== null) {
            $schema['example'] = $this->example;
        }

        return [...$schema, 'description' => $description];
    }
}
