<?php

declare(strict_types=1);

namespace App\Support\Demo;

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Audience\Models\Reader;
use App\Modules\Platform\Settings\EditionSettings;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * The demo's two shared sign-ins (config newsforge.demo.accounts): an owner for
 * the admin and a reader for the public site. Built with the demo newsroom on
 * the demo install only, and rebuilt by the nightly reset. Their passwords are
 * public, so the demo refuses any write that would change them (DemoGuard).
 */
final readonly class DemoAccounts
{
    public function __construct(private Config $config, private EditionSettings $editions) {}

    public function enabled(): bool
    {
        return $this->config->get('newsforge.demo.install') === true;
    }

    /**
     * Creates both accounts (or puts them back as configured).
     *
     * @return array{owner: int, reader: int}
     */
    public function ensure(): array
    {
        // They speak the demo's main language.
        $main = $this->editions->default_locale;
        $owner = User::query()->firstOrNew(['email' => $this->email('owner')]);
        $owner->forceFill(['name' => __('demo.accounts.owner_name', [], $main), 'password' => $this->password('owner'), 'email_verified_at' => now()])->save();
        $owner->syncRoles([SystemRole::Owner->value]);

        $reader = Reader::query()->firstOrNew(['email' => $this->email('reader')]);
        $reader->forceFill(['name' => __('demo.accounts.reader_name', [], $main), 'password' => $this->password('reader'), 'locale' => $main, 'email_verified_at' => now(), 'banned_at' => null])->save();

        return ['owner' => $owner->id, 'reader' => $reader->id];
    }

    public function owner(): ?User
    {
        return User::query()->where('email', $this->email('owner'))->first();
    }

    public function reader(): ?Reader
    {
        return Reader::query()->where('email', $this->email('reader'))->first();
    }

    /** @param 'owner'|'reader' $role */
    public function email(string $role): string
    {
        $email = $this->config->get('newsforge.demo.accounts.'.$role.'.email');

        return is_string($email) ? $email : '';
    }

    /** @param 'owner'|'reader' $role */
    public function password(string $role): string
    {
        $password = $this->config->get('newsforge.demo.accounts.'.$role.'.password');

        return is_string($password) ? $password : '';
    }
}
