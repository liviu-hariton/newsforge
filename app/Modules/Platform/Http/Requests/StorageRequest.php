<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use App\Modules\Platform\Settings\StorageSettings;
use App\Modules\Platform\Storage\S3Connection;
use App\Modules\Platform\Storage\StorageDriver;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\RequiredIf;

/**
 * Settings → Storage. The access keys are never shown again: leaving them
 * empty keeps the saved ones.
 */
final class StorageRequest extends FormRequest
{
    /** Bucket names as S3 allows them: 3–63 lowercase letters, digits, dots and hyphens. */
    private const string BUCKET = '/^[a-z0-9][a-z0-9.\-]{1,61}[a-z0-9]$/';

    /**
     * @return array<string, list<string|ValidationRule|Enum|RequiredIf>>
     */
    public function rules(): array
    {
        $s3 = fn (): bool => $this->bucketNeeded();
        $stored = resolve(StorageSettings::class);

        return [
            'driver' => ['required', Rule::enum(StorageDriver::class)],
            'endpoint' => ['nullable', 'url:https,http', 'max:255'],
            'region' => [Rule::requiredIf($s3), 'nullable', 'string', 'max:64', 'regex:/^[a-z0-9\-]+$/'],
            'bucket' => [Rule::requiredIf($s3), 'nullable', 'string', 'regex:'.self::BUCKET],
            'private_bucket' => ['nullable', 'string', 'regex:'.self::BUCKET],
            'access_key' => [Rule::requiredIf(fn (): bool => $s3() && $stored->key === null), 'nullable', 'string', 'max:255'],
            'secret_key' => [Rule::requiredIf(fn (): bool => $s3() && $stored->secret === null), 'nullable', 'string', 'max:255'],
            'path_style' => ['boolean'],
            'public_url' => [Rule::requiredIf($s3), 'nullable', 'url:https,http', 'max:255'],
            'public_acl' => ['boolean'],
        ];
    }

    public function driver(): StorageDriver
    {
        return $this->routeIs('*.test') ? StorageDriver::S3 : $this->enum('driver', StorageDriver::class) ?? StorageDriver::Local;
    }

    /**
     * The bucket as typed, with the saved keys where the fields were left
     * empty. Null when the shop stays on its own disk.
     */
    public function connection(StorageSettings $stored): ?S3Connection
    {
        if (! $this->bucketNeeded()) {
            return null;
        }

        $text = fn (string $field): ?string => $this->filled($field) ? trim($this->string($field)->value()) : null;

        return new S3Connection(
            endpoint: $text('endpoint'),
            region: $text('region') ?? 'auto',
            bucket: (string) $text('bucket'),
            privateBucket: $text('private_bucket'),
            key: (string) ($text('access_key') ?? $stored->key),
            secret: (string) ($text('secret_key') ?? $stored->secret),
            pathStyle: $this->boolean('path_style'),
            publicUrl: (string) $text('public_url'),
            publicAcl: $this->boolean('public_acl'),
        );
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return collect(['endpoint', 'region', 'bucket', 'private_bucket', 'access_key', 'secret_key', 'public_url'])
            ->mapWithKeys(static fn (string $field): array => [$field => mb_strtolower(__('platform.storage.fields.'.$field))])
            ->all();
    }

    private function bucketNeeded(): bool
    {
        return $this->routeIs('*.test') || $this->input('driver') === StorageDriver::S3->value;
    }
}
