<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Access;

use App\Models\User;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\RecoveryCode;
use RuntimeException;

/**
 * Moves a person's two-factor authentication to another app or phone. The
 * new key is offered first and switched in only once the new app gives a
 * correct code: until then the old app and recovery codes keep working, so
 * an unfinished move never leaves the account on its password alone. The
 * move brings new recovery codes, since the old ones may be on the old phone.
 */
final readonly class MoveTwoFactor
{
    public function __construct(private TwoFactorAuthenticationProvider $provider) {}

    /** A new key for the new app. */
    public function newSecret(): string
    {
        $secret = $this->provider->generateSecretKey();

        return is_string($secret) ? $secret : throw new RuntimeException('The two-factor provider gave no key.');
    }

    /** The QR code the new app scans, as inline SVG. */
    public function qrCode(User $user, string $secret): string
    {
        $svg = new Writer(new ImageRenderer(
            new RendererStyle(192, 0, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(45, 55, 72))),
            new SvgImageBackEnd,
        ))->writeString($this->provider->qrCodeUrl(config()->string('app.name'), $user->email, $secret));

        return trim(substr($svg, (int) strpos($svg, "\n") + 1));
    }

    /** Switches to the new key if the code comes from it; false leaves everything as it was. */
    public function confirm(User $user, string $secret, string $code): bool
    {
        if (preg_match('/^\d{6}$/', $code) !== 1 || ! $this->provider->verify($secret, $code)) {
            return false;
        }

        $encrypter = Fortify::currentEncrypter();
        $user->forceFill([
            'two_factor_secret' => $encrypter->encrypt($secret),
            'two_factor_recovery_codes' => $encrypter->encrypt((string) json_encode(Collection::times(8, static fn (): string => RecoveryCode::generate())->all())),
            'two_factor_confirmed_at' => now(),
        ])->save();

        activity('access')->causedBy($user)->performedOn($user)->event('updated')->log('staff.two_factor_moved');

        return true;
    }
}
