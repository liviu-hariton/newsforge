<?php

declare(strict_types=1);

namespace App\Modules\Audience;

use App\Modules\Audience\Accounts\DatabaseReaderLists;
use App\Modules\Audience\Accounts\SessionReaderAccounts;
use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderLists;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\SignIn\SocialSignIn;
use App\Modules\Audience\Support\EditionReaderPages;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\CredentialField;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use Override;

/**
 * Reader accounts, groups, follows, saved items, reading history and
 * preferences (PLAN › Readers). Readers sign in through their own guard,
 * never the staff one.
 */
final class AudienceServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->singleton(ReaderAccounts::class, SessionReaderAccounts::class);
        $this->app->singleton(ReaderLists::class, DatabaseReaderLists::class);
        $this->app->singleton(ReaderPages::class, EditionReaderPages::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));

        $drivers = $this->app->make(Drivers::class);

        foreach (SocialSignIn::PROVIDERS as $key => $name) {
            $drivers->register(new DriverDefinition(DriverFamily::SignIn, $key, $name, SocialSignIn::class, [
                CredentialField::text('client_id', 'audience.integration.client_id'),
                CredentialField::secret('client_secret', 'audience.integration.client_secret'),
            ]));
        }
    }
}
