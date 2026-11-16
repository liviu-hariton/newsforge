<?php

declare(strict_types=1);

namespace App\Modules\Platform\Storage;

enum StorageDriver: string
{
    case Local = 'local';
    case S3 = 's3';

    public function label(): string
    {
        return __('platform.storage.drivers.'.$this->value);
    }

    /** The disk new public media goes to. */
    public function publicDisk(): string
    {
        return match ($this) {
            self::Local => 'media',
            self::S3 => S3Disks::MEDIA,
        };
    }

    /** The disk new private files go to. */
    public function privateDisk(): string
    {
        return match ($this) {
            self::Local => 'private',
            self::S3 => S3Disks::PRIVATE,
        };
    }
}
