<?php

declare(strict_types=1);

namespace App\Modules\Search\Http\Requests;

use App\Modules\Search\Data\SearchDriver;
use App\Modules\Search\Engines\TypesenseConnection;
use App\Modules\Search\Settings\SearchSettings;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\RequiredIf;

/**
 * Settings → Search. Nodes are typed one per line. The API key is never shown
 * again: leaving it empty keeps the saved one.
 */
final class SearchSettingsRequest extends FormRequest
{
    /**
     * @return array<string, list<string|ValidationRule|Enum|RequiredIf|Closure>>
     */
    public function rules(): array
    {
        $typesense = fn (): bool => $this->typesenseNeeded();
        $stored = resolve(SearchSettings::class);

        return [
            'driver' => [Rule::requiredIf(fn (): bool => ! $this->routeIs('*.test')), Rule::enum(SearchDriver::class)],
            'nodes' => [Rule::requiredIf($typesense), 'nullable', 'string', 'max:2000', static function (string $attribute, mixed $value, Closure $fail): void {
                $nodes = self::lines($value);

                if (count($nodes) > 9) {
                    $fail(__('search.settings.errors.too_many_nodes'));
                }

                foreach ($nodes as $node) {
                    if (TypesenseConnection::node($node) === null) {
                        $fail(__('search.settings.errors.node_invalid', ['node' => $node]));

                        return;
                    }
                }
            }],
            'api_key' => [Rule::requiredIf(fn (): bool => $typesense() && ! $this->keepsStoredKey($stored)), 'nullable', 'string', 'max:255'],
            'collection' => [Rule::requiredIf($typesense), 'nullable', 'string', 'max:64', 'regex:/^[a-z0-9][a-z0-9_\-]*$/'],
            'timeout' => [Rule::requiredIf($typesense), 'nullable', 'numeric', 'between:0.5,10'],
        ];
    }

    public function driver(): SearchDriver
    {
        return $this->routeIs('*.test') ? SearchDriver::Typesense : $this->enum('driver', SearchDriver::class) ?? SearchDriver::Postgres;
    }

    /**
     * The cluster as typed, with the saved key where the field was left empty
     * and the nodes are the saved ones. Null for PostgreSQL alone.
     */
    public function connection(SearchSettings $stored): ?TypesenseConnection
    {
        if (! $this->typesenseNeeded()) {
            return null;
        }

        return new TypesenseConnection(
            nodes: self::lines($this->input('nodes')),
            apiKey: $this->filled('api_key') ? trim($this->string('api_key')->value()) : ($this->keepsStoredKey($stored) ? (string) $stored->api_key : ''),
            collection: trim($this->string('collection')->value()),
            timeout: $this->float('timeout', 2.0),
        );
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $attributes = [];

        foreach (['nodes', 'api_key', 'collection', 'timeout'] as $field) {
            $label = __('search.settings.fields.'.$field);
            $attributes[$field] = mb_strtolower(is_string($label) ? $label : $field);
        }

        return $attributes;
    }

    /** @return list<string> one node URL per line (commas accepted too), without trailing slashes */
    private static function lines(mixed $value): array
    {
        $lines = preg_split('/[\s,]+/', is_string($value) ? $value : '') ?: [];

        return array_values(array_unique(array_map(static fn (string $line): string => rtrim($line, '/'), array_filter($lines, static fn (string $line): bool => $line !== ''))));
    }

    /**
     * The saved key is reused only for the saved nodes: it travels in a
     * header, so new addresses need the key typed again, or anyone who can
     * change them could send it elsewhere.
     */
    private function keepsStoredKey(SearchSettings $stored): bool
    {
        if (in_array($stored->api_key, [null, ''], true)) {
            return false;
        }

        $typed = self::lines($this->input('nodes'));
        $saved = array_map(static fn (string $node): string => rtrim($node, '/'), $stored->nodes);
        sort($typed);
        sort($saved);

        return $typed === $saved;
    }

    private function typesenseNeeded(): bool
    {
        return $this->routeIs('*.test') || $this->input('driver') === SearchDriver::Typesense->value;
    }
}
