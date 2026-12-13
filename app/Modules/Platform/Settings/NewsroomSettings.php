<?php

declare(strict_types=1);

namespace App\Modules\Platform\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Who publishes the site: the name readers see, the legal entity behind it
 * and how to reach it. Feeds the public header and footer, e-mails and the
 * Organization / NewsMediaOrganization markup (only filled values are used).
 */
final class NewsroomSettings extends Settings
{
    public string $name = 'Newsforge';

    /** @var array<string, string> one line under the name, per edition (locale => text) */
    public array $tagline = [];

    public ?string $legal_name = null;

    public ?string $email = null;

    public ?string $phone = null;

    public ?string $address = null;

    public ?int $founding_year = null;

    /** Public path of the logo under storage/app/public, e.g. "newsroom/logo.svg". */
    public ?string $logo_path = null;

    /** The logo for the dark theme (light lettering), under storage/app/public; null uses the logo in both. */
    public ?string $logo_dark_path = null;

    /** @var list<string> profile URLs (sameAs) */
    public array $profiles = [];

    /** "Publicat cu Newsforge" in the public footer; the newsroom may switch it off. */
    public bool $show_powered_by = true;

    /** The newsroom's time zone (e.g. "Europe/Bucharest"); null keeps the server's APP_TIMEZONE. */
    public ?string $timezone = null;

    /** The address e-mails are sent from; null keeps the server's MAIL_FROM_ADDRESS. */
    public ?string $mail_from_address = null;

    /** The name e-mails are sent as; null keeps the server's MAIL_FROM_NAME. */
    public ?string $mail_from_name = null;

    public static function group(): string
    {
        return 'newsroom';
    }
}
