<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Install;

use App\Modules\Platform\Actions\SaveEditions;
use App\Modules\Platform\Actions\SaveNewsroom;
use App\Modules\Platform\Runtime\NewsroomRuntime;
use App\Modules\Platform\Settings\EditionSettings;
use App\Modules\Platform\Settings\NewsroomSettings;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * The install wizard's newsroom step (and `newsforge:install`): the name, the
 * legal entity, the logo, the main edition and the time zone. Everything else
 * on Settings → Newsroom keeps its value.
 */
final readonly class SaveIdentity
{
    public function __construct(
        private NewsroomSettings $settings,
        private EditionSettings $editions,
        private SaveNewsroom $newsroom,
        private SaveEditions $saveEditions,
        private NewsroomRuntime $runtime,
    ) {}

    public function handle(string $name, ?string $legalName, string $defaultLocale, string $timezone, ?UploadedFile $logo = null): void
    {
        if (! NewsroomRuntime::validTimezone($timezone)) {
            throw new InvalidArgumentException(sprintf('"%s" is not a time zone.', $timezone));
        }

        $s = $this->settings;

        $this->newsroom->handle([
            'name' => $name,
            'tagline' => $s->tagline,
            'legal_name' => $legalName,
            'email' => $s->email,
            'phone' => $s->phone,
            'address' => $s->address,
            'founding_year' => $s->founding_year,
            'profiles' => $s->profiles,
            'show_powered_by' => $s->show_powered_by,
        ], ['logo' => $logo, 'logo_dark' => null, 'remove_logo' => false, 'remove_logo_dark' => false]);

        $s->timezone = $timezone;
        $s->save();

        // A changed main edition keeps the other editions already chosen.
        $this->saveEditions->handle($defaultLocale, array_values(array_diff($this->editions->locales, [$this->editions->default_locale])));
        $this->runtime->configure($s);
    }
}
