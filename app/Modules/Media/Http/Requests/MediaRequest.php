<?php

declare(strict_types=1);

namespace App\Modules\Media\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class MediaRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:200'],
            'alt' => ['nullable', 'array'],
            'alt.*' => ['nullable', 'string', 'max:300'],
            'caption' => ['nullable', 'array'],
            'caption.*' => ['nullable', 'string', 'max:2000'],
            'credit' => ['nullable', 'string', 'max:200'],
            'copyright' => ['nullable', 'string', 'max:200'],
            'source' => ['nullable', 'string', 'max:200'],
            'licence_expires_on' => ['nullable', 'date'],
            'focal_x' => ['required', 'numeric', 'between:0,1'],
            'focal_y' => ['required', 'numeric', 'between:0,1'],
            'is_ai_generated' => ['boolean'],
        ];
    }

    /**
     * @return array{title: string|null, alt: array<string, string|null>, caption: array<string, string|null>, credit: string|null, copyright: string|null, source: string|null, licence_expires_on: string|null, focal_x: float, focal_y: float, is_ai_generated: bool}
     */
    public function media(): array
    {
        $optional = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->trim()->value() : null;
        $translated = function (string $key): array {
            $values = $this->input($key, []);
            $clean = [];

            foreach (is_array($values) ? $values : [] as $locale => $value) {
                $clean[(string) $locale] = is_string($value) && trim($value) !== '' ? trim($value) : null;
            }

            return $clean;
        };

        return [
            'title' => $optional('title'),
            'alt' => $translated('alt'),
            'caption' => $translated('caption'),
            'credit' => $optional('credit'),
            'copyright' => $optional('copyright'),
            'source' => $optional('source'),
            'licence_expires_on' => $optional('licence_expires_on'),
            'focal_x' => round($this->float('focal_x'), 4),
            'focal_y' => round($this->float('focal_y'), 4),
            'is_ai_generated' => $this->boolean('is_ai_generated'),
        ];
    }
}
