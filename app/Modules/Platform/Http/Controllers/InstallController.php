<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Modules\Platform\Actions\Access\SyncPermissions;
use App\Modules\Platform\Actions\Install\CreateOwner;
use App\Modules\Platform\Actions\Install\SaveIdentity;
use App\Modules\Platform\Actions\SaveEditions;
use App\Modules\Platform\Http\Middleware\InstallerOpen;
use App\Modules\Platform\Install\EnvironmentCheck;
use App\Modules\Platform\Install\InstallState;
use App\Modules\Platform\Install\Wizard;
use App\Modules\Platform\Settings\EditionSettings;
use App\Modules\Platform\Settings\NewsroomSettings;
use DateTimeZone;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Console\Kernel as Artisan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Throwable;

/**
 * The install wizard's first half (PLAN › Install wizard): setup token,
 * environment, database, the newsroom's identity and the owner account.
 * InstallSetupController has the rest.
 */
final readonly class InstallController
{
    /** Raster only, as on Settings → Newsroom: an SVG could carry script. */
    private const string LOGO_RULES = 'nullable|file|mimes:png,jpg,jpeg,webp|max:1024';

    public function __construct(private Wizard $wizard) {}

    public function welcome(InstallState $install): View
    {
        // Created now if composer did not create it already.
        $install->token();

        return $this->page('token', 'platform.install.welcome', ['tokenPath' => 'storage/app/install-token']);
    }

    public function token(Request $request, InstallState $install): RedirectResponse
    {
        $request->validate(['token' => ['required', 'string']]);

        if (! $install->tokenMatches($request->string('token')->value())) {
            return back()->withErrors(['token' => __('platform.install.token_wrong')]);
        }

        $request->session()->regenerate();
        $request->session()->put(InstallerOpen::SESSION_KEY, true);

        return to_route('install.environment');
    }

    public function environment(EnvironmentCheck $environment): View
    {
        return $this->page('environment', 'platform.install.environment', ['areas' => $environment->run(), 'blocked' => $environment->blocks()]);
    }

    public function database(EnvironmentCheck $environment): View|RedirectResponse
    {
        if ($environment->blocks()) {
            return to_route('install.environment');
        }

        return $this->page('database', 'platform.install.database', ['pending' => $this->wizard->pendingMigrations()]);
    }

    public function migrate(Artisan $artisan, SyncPermissions $permissions, EnvironmentCheck $environment): RedirectResponse
    {
        if ($environment->blocks()) {
            return to_route('install.environment');
        }

        try {
            $artisan->call('migrate', ['--force' => true]);
            $permissions->handle();
        } catch (Throwable $throwable) {
            return to_route('install.database')->withErrors(['database' => $throwable->getMessage()]);
        }

        return to_route('install.newsroom')->with('status', __('platform.install.migrated'));
    }

    public function newsroom(NewsroomSettings $settings, EditionSettings $editions, Config $config): View
    {
        return $this->page('newsroom', 'platform.install.newsroom', [
            'settings' => $settings,
            'defaultLocale' => $editions->default_locale,
            'locales' => SaveEditions::supported($config),
            'timezone' => $settings->timezone ?? $config->string('app.timezone'),
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function saveNewsroom(Request $request, SaveIdentity $save, Config $config): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'default_locale' => ['required', Rule::in(SaveEditions::supported($config))],
            'timezone' => ['required', 'timezone:all'],
            'logo' => self::LOGO_RULES,
        ]);

        $legalName = trim($request->string('legal_name')->value());

        $save->handle(
            trim($request->string('name')->value()),
            $legalName === '' ? null : $legalName,
            $request->string('default_locale')->value(),
            $request->string('timezone')->value(),
            $request->file('logo'),
        );

        return to_route($this->wizard->next('newsroom'));
    }

    public function owner(): View
    {
        return $this->page('owner', 'platform.install.owner', ['owner' => $this->wizard->owner()]);
    }

    public function saveOwner(Request $request, CreateOwner $createOwner): RedirectResponse
    {
        // One owner from the wizard; more people are invited from the admin.
        if (! $this->wizard->ownerExists()) {
            $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'confirmed', Password::defaults()],
            ]);

            $createOwner->handle($request->string('name')->value(), $request->string('email')->value(), $request->string('password')->value());
        }

        return to_route($this->wizard->next('owner'));
    }

    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    private function page(string $step, string $view, array $data = []): View
    {
        return view($view, [
            'step' => $step,
            'number' => $this->wizard->number($step),
            'total' => count(Wizard::STEPS),
            'next' => $this->wizard->next($step),
            'back' => $this->wizard->previous($step),
            ...$data,
        ]);
    }
}
