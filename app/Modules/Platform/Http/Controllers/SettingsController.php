<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\SettingsSection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Settings: the sections the signed-in person may open. Modules add their
 * own through SettingsSections.
 */
final class SettingsController
{
    public function __invoke(Request $request, SettingsSections $registry): View
    {
        $user = $request->user();
        $sections = array_values(array_filter(
            $registry->all(),
            static fn (SettingsSection $section): bool => $user?->can($section->permission) ?? false,
        ));

        abort_if($sections === [], 403);

        return view('platform.settings.index', ['sections' => $sections]);
    }
}
