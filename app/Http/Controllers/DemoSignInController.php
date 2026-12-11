<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Models\Reader;
use App\Support\Demo\DemoAccounts;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * One click into the demo as its shared owner or reader (demo install only;
 * a 404 everywhere else).
 */
final class DemoSignInController
{
    public function __invoke(Request $request, string $role, DemoAccounts $accounts, Auth $auth, ReaderPages $pages): RedirectResponse
    {
        abort_unless($accounts->enabled(), 404);

        if ($role === 'owner') {
            $owner = $accounts->owner();
            abort_if(! $owner instanceof User, 404);
            $auth->guard('web')->login($owner);
            $request->session()->regenerate();

            return to_route('admin.dashboard');
        }

        $reader = $accounts->reader();
        abort_if(! $reader instanceof Reader, 404);
        $auth->guard('reader')->login($reader);
        $request->session()->regenerate();

        return redirect()->to($pages->url('account', app()->getLocale()));
    }
}
