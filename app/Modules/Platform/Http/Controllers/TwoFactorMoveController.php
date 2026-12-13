<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Models\User;
use App\Modules\Platform\Actions\Access\MoveTwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

/**
 * Account and security › Move to a new phone. The new key waits in the
 * session, encrypted, until the new app confirms it.
 */
final class TwoFactorMoveController
{
    public const string SESSION_KEY = 'newsforge.two_factor_move';

    public function start(Request $request, MoveTwoFactor $move): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($user->hasEnabledTwoFactorAuthentication(), 409);

        $request->session()->put(self::SESSION_KEY, Crypt::encryptString($move->newSecret()));

        return to_route('admin.security')->withFragment('security-2fa');
    }

    public function confirm(Request $request, MoveTwoFactor $move): RedirectResponse
    {
        $user = $this->user($request);
        $secret = self::pending($request);
        $code = $request->string('code')->trim()->toString();

        if ($secret === null) {
            return to_route('admin.security');
        }

        if (! $move->confirm($user, $secret, $code)) {
            throw ValidationException::withMessages(['code' => __('platform.security.move_wrong_code')])->errorBag('moveTwoFactor');
        }

        $request->session()->forget(self::SESSION_KEY);

        return to_route('admin.security')->with('status', 'two-factor-moved')->withFragment('security-2fa');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return to_route('admin.security')->withFragment('security-2fa');
    }

    /** The new key waiting for confirmation, if a move is under way. */
    public static function pending(Request $request): ?string
    {
        $stored = $request->session()->get(self::SESSION_KEY);

        return is_string($stored) ? rescue(static fn (): string => Crypt::decryptString($stored), null, false) : null;
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
