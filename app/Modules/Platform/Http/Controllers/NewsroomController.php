<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Modules\Platform\Actions\Install\SaveSender;
use App\Modules\Platform\Actions\SaveNewsroom;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Platform\Runtime\NewsroomRuntime;
use App\Modules\Platform\Settings\NewsroomSettings;
use DateTimeZone;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Settings → Newsroom: the name, tagline per edition, logos, contact and legal details, time zone and e-mail sender. */
final class NewsroomController
{
    /** Raster only: an uploaded SVG could carry script on the site's own address. */
    private const string LOGO_RULES = 'nullable|file|mimes:png,jpg,jpeg,webp|max:1024';

    public function edit(NewsroomSettings $settings, Newsroom $newsroom, Config $config): View
    {
        return view('platform.newsroom.edit', [
            'settings' => $settings,
            'identity' => $newsroom->identity(),
            'timezone' => $settings->timezone ?? $config->string('app.timezone'),
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(Request $request, Editions $editions, SaveNewsroom $save, SaveSender $sender, NewsroomSettings $settings, NewsroomRuntime $runtime): RedirectResponse
    {
        $locales = $editions->enabled();

        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['array:'.implode(',', $locales)],
            'tagline.*' => ['nullable', 'string', 'max:200'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'email' => ['nullable', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'founding_year' => ['nullable', 'integer', 'between:1500,'.now()->year],
            'profiles' => ['nullable', 'string', 'max:4000'],
            'show_powered_by' => ['boolean'],
            'logo' => self::LOGO_RULES,
            'logo_dark' => self::LOGO_RULES,
            'remove_logo' => ['boolean'],
            'remove_logo_dark' => ['boolean'],
            'timezone' => ['nullable', 'timezone:all'],
            'mail_from_address' => ['nullable', 'email', 'max:200'],
            'mail_from_name' => ['nullable', 'string', 'max:120'],
        ]);

        $tagline = [];

        foreach ($locales as $locale) {
            $text = trim($request->string('tagline.'.$locale)->value());

            if ($text !== '') {
                $tagline[$locale] = $text;
            }
        }

        $text = static fn (string $key): ?string => ($value = trim($request->string($key)->value())) === '' ? null : $value;
        $profiles = array_values(array_filter(
            array_map(trim(...), preg_split('/\R/', $request->string('profiles')->value()) ?: []),
            static fn (string $url): bool => filter_var($url, FILTER_VALIDATE_URL) !== false && str_starts_with($url, 'https://'),
        ));

        $save->handle([
            'name' => trim($request->string('name')->value()),
            'tagline' => $tagline,
            'legal_name' => $text('legal_name'),
            'email' => $text('email'),
            'phone' => $text('phone'),
            'address' => $text('address'),
            'founding_year' => $request->filled('founding_year') ? $request->integer('founding_year') : null,
            'profiles' => $profiles,
            'show_powered_by' => $request->boolean('show_powered_by'),
        ], [
            'logo' => $request->file('logo'),
            'logo_dark' => $request->file('logo_dark'),
            'remove_logo' => $request->boolean('remove_logo'),
            'remove_logo_dark' => $request->boolean('remove_logo_dark'),
        ]);

        // Times are stored with their zone: a new one changes how they read, never when they happen.
        if ($request->filled('timezone')) {
            $settings->timezone = $request->string('timezone')->value();
            $settings->save();
            $runtime->configure($settings);
        }

        $sender->handle($text('mail_from_address'), $text('mail_from_name'));

        return to_route('admin.settings.newsroom.edit')->with('status', __('platform.newsroom.saved'));
    }
}
