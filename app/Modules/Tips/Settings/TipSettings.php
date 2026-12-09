<?php

declare(strict_types=1);

namespace App\Modules\Tips\Settings;

use Spatie\LaravelSettings\Settings;

/** How sources can reach the newsroom safely, and how long tips are kept. */
final class TipSettings extends Settings
{
    /** Whether the public tip page exists (and the footer links to it). */
    public bool $enabled = true;

    /** A Signal number or username, shown as the safer channel. */
    public ?string $signal = null;

    /** The newsroom's SecureDrop (or similar) address, if it runs one. */
    public ?string $securedrop = null;

    /** Days after which a tip and its files are deleted. */
    public int $retention_days = 90;

    public static function group(): string
    {
        return 'tips';
    }
}
