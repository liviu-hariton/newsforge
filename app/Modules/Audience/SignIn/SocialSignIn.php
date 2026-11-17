<?php

declare(strict_types=1);

namespace App\Modules\Audience\SignIn;

use App\Modules\Platform\Data\DriverConfig;
use InvalidArgumentException;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\SocialiteManager;

/**
 * A sign-in provider (Settings → Integrations → Reader sign-in), built with
 * the newsroom's own app credentials. Only the e-mail and name are asked for.
 */
final readonly class SocialSignIn
{
    /** The providers Socialite ships, by key. */
    public const array PROVIDERS = ['google' => 'Google', 'facebook' => 'Facebook', 'x' => 'X'];

    public function __construct(public DriverConfig $config) {}

    public function provider(string $key, string $redirect): Provider
    {
        if (! isset(self::PROVIDERS[$key])) {
            throw new InvalidArgumentException('No sign-in provider "'.$key.'".');
        }

        // The credentials live in Settings → Integrations, not in .env: handed to Socialite for this request.
        config(['services.'.$key => ['client_id' => $this->config->string('client_id'), 'client_secret' => $this->config->string('client_secret'), 'redirect' => $redirect]]);
        $manager = Socialite::getFacadeRoot();

        if ($manager instanceof SocialiteManager) {
            $manager->forgetDrivers();
        }

        $provider = Socialite::driver($key);

        return $provider instanceof Provider ? $provider : throw new InvalidArgumentException('Not a Socialite provider.');
    }
}
