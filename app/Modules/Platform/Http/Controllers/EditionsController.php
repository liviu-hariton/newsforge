<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Modules\Platform\Actions\SaveEditions;
use App\Modules\Platform\Settings\EditionSettings;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Settings → Languages: which editions the newsroom publishes. The main one is chosen at install. */
final class EditionsController
{
    public function edit(EditionSettings $editions, Config $config): View
    {
        return view('platform.editions.edit', [
            'defaultLocale' => $editions->default_locale,
            'enabled' => $editions->locales,
            'locales' => SaveEditions::supported($config),
        ]);
    }

    public function update(Request $request, SaveEditions $save, EditionSettings $editions, Config $config): RedirectResponse
    {
        $request->validate([
            'locales' => ['array'],
            'locales.*' => ['string', Rule::in(SaveEditions::supported($config))],
        ]);

        $save->handle($editions->default_locale, array_values(array_filter((array) $request->input('locales', []), is_string(...))));

        return to_route('admin.settings.languages.edit')->with('status', __('platform.editions.saved'));
    }
}
