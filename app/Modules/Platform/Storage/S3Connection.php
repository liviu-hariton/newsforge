<?php

declare(strict_types=1);

namespace App\Modules\Platform\Storage;

use App\Modules\Platform\Settings\StorageSettings;

/**
 * An S3-compatible bucket as typed in Settings → Storage, saved or not, and the
 * two disks built on it: public media under `media/`, private files under
 * `private/` (in the private bucket when there is one).
 */
final readonly class S3Connection
{
    public function __construct(
        public ?string $endpoint,
        public string $region,
        public string $bucket,
        public ?string $privateBucket,
        public string $key,
        public string $secret,
        public bool $pathStyle,
        public string $publicUrl,
        public bool $publicAcl,
    ) {}

    /** Null while the bucket is not set up. */
    public static function fromSettings(StorageSettings $settings): ?self
    {
        if (in_array(null, [$settings->bucket, $settings->key, $settings->secret, $settings->public_url], true)) {
            return null;
        }

        return new self(
            endpoint: $settings->endpoint,
            region: $settings->region,
            bucket: $settings->bucket,
            privateBucket: $settings->private_bucket,
            key: $settings->key,
            secret: $settings->secret,
            pathStyle: $settings->path_style,
            publicUrl: $settings->public_url,
            publicAcl: $settings->public_acl,
        );
    }

    /** Whether private files share the public bucket (under `private/`). */
    public function sharesBucket(): bool
    {
        return $this->privateBucket === null || $this->privateBucket === $this->bucket;
    }

    /** The public address of a file on the media disk. */
    public function publicUrlFor(string $path): string
    {
        return rtrim($this->publicUrl, '/').'/'.S3Disks::MEDIA_ROOT.'/'.ltrim($path, '/');
    }

    /** Where a private file would be, if the bucket let anyone read it. */
    public function exposedUrlFor(string $path): string
    {
        return rtrim($this->publicUrl, '/').'/'.S3Disks::PRIVATE_ROOT.'/'.ltrim($path, '/');
    }

    /** @return array<string, mixed> */
    public function mediaDisk(): array
    {
        $disk = $this->disk($this->bucket, S3Disks::MEDIA_ROOT) + ['url' => rtrim($this->publicUrl, '/').'/'.S3Disks::MEDIA_ROOT];

        // Without an ACL the bucket's own policy decides; R2 and others refuse ACL headers.
        return $this->publicAcl ? $disk + ['visibility' => 'public'] : $disk;
    }

    /** @return array<string, mixed> */
    public function privateDisk(): array
    {
        return $this->disk($this->privateBucket ?? $this->bucket, S3Disks::PRIVATE_ROOT);
    }

    /** @return array<string, mixed> */
    private function disk(string $bucket, string $root): array
    {
        return [
            'driver' => 's3',
            'key' => $this->key,
            'secret' => $this->secret,
            'region' => $this->region,
            'bucket' => $bucket,
            'endpoint' => $this->endpoint,
            'use_path_style_endpoint' => $this->pathStyle,
            'root' => $root,
            'throw' => true,
            'report' => false,
        ];
    }
}
