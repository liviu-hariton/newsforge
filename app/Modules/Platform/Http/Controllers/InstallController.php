<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Modules\Platform\Actions\Access\SyncPermissions;
use App\Modules\Platform\Actions\Install\CreateOwner;
use App\Modules\Platform\Http\Middleware\InstallerOpen;
use App\Modules\Platform\Install\EnvironmentCheck;
use App\Modules\Platform\Install\InstallState;
use Illuminate\Contracts\Console\Kernel as Artisan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Throwable;

/**
 * The install wizard (PLAN › Install wizard): setup token, environment,
 * database, owner account. Later phases add newsroom identity, languages, email,
 * services and background work between database and owner.
 */
final class InstallController
{
    public function welcome(InstallState $install): View
    {
        // Created now if composer did not create it already.
        $install->token();

        return view('platform.install.welcome', ['step' => 1, 'tokenPath' => 'storage/app/install-token']);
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
        return view('platform.install.environment', ['step' => 2, 'areas' => $environment->run(), 'blocked' => $environment->blocks()]);
    }

    public function database(EnvironmentCheck $environment): View|RedirectResponse
    {
        if ($environment->blocks()) {
            return to_route('install.environment');
        }

        return view('platform.install.database', ['step' => 3, 'pending' => $this->pendingMigrations()]);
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

        return to_route('install.owner')->with('status', __('platform.install.migrated'));
    }

    public function owner(): View|RedirectResponse
    {
        if ($this->pendingMigrations() !== 0) {
            return to_route('install.database');
        }

        return view('platform.install.owner', ['step' => 4]);
    }

    public function finish(Request $request, CreateOwner $createOwner, InstallState $install, Artisan $artisan): RedirectResponse
    {
        if ($this->pendingMigrations() !== 0) {
            return to_route('install.database');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'start' => ['nullable', 'in:empty,demo'],
        ]);

        $createOwner->handle($request->string('name')->value(), $request->string('email')->value(), $request->string('password')->value());
        $install->markInstalled();
        $request->session()->forget(InstallerOpen::SESSION_KEY);

        // "Start with the demo newsroom": Gazeta Deltei, built through the app's own actions.
        if ($request->input('start') === 'demo') {
            $artisan->call('newsforge:demo');
        }

        return to_route('login')->with('status', __('platform.install.done'));
    }

    /** Migrations not yet run; -1 when the database cannot be read. */
    private function pendingMigrations(): int
    {
        try {
            $migrator = resolve(Migrator::class);
            $ran = $migrator->getRepository()->repositoryExists() ? $migrator->getRepository()->getRan() : [];
            $files = $migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()]);

            return count(array_diff(array_keys($files), $ran));
        } catch (Throwable) {
            return -1;
        }
    }
}
