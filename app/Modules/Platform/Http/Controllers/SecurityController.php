<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Models\User;
use App\Modules\Platform\Actions\Access\MoveTwoFactor;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Laravel\Fortify\Fortify;

/**
 * The signed-in person's account: details, password and two-factor
 * authentication. The forms post to Fortify's routes.
 */
final class SecurityController
{
    public function __invoke(Request $request, Config $config, MoveTwoFactor $move, Editions $editions): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $pending = $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null;
        $secret = $pending ? Fortify::currentEncrypter()->decrypt($user->two_factor_secret) : null;

        $moving = $user->hasEnabledTwoFactorAuthentication() ? TwoFactorMoveController::pending($request) : null;

        return view('platform.security', [
            'user' => $user,
            'twoFactorEnabled' => $user->hasEnabledTwoFactorAuthentication(),
            'twoFactorPending' => $pending,
            'twoFactorRequired' => (bool) $config->get('newsforge.admin.two_factor_required'),
            'setupKey' => is_string($secret) ? trim(chunk_split($secret, 4, ' ')) : null,
            'qrCode' => $pending ? $user->twoFactorQrCodeSvg() : null,
            'moveQrCode' => $moving !== null ? $move->qrCode($user, $moving) : null,
            'moveKey' => $moving !== null ? trim(chunk_split($moving, 4, ' ')) : null,
            'languages' => array_values(array_filter((array) $config->get('newsforge.editions.locales'), is_string(...))),
            'newsroomLanguage' => $editions->default(),
            'recoveryCodes' => $user->hasEnabledTwoFactorAuthentication() ? $user->recoveryCodes() : [],
        ]);
    }
}
