<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Models\User;
use App\Modules\Platform\Contracts\Dashboard;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** The admin's first page: each module's figures, alerts and panels the signed-in person may see. */
final class DashboardController
{
    public function __invoke(Request $request, Dashboard $dashboard): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $now = CarbonImmutable::now(config()->string('app.timezone'))->locale(app()->getLocale());

        return view('platform.dashboard', [
            'content' => $dashboard->for($user),
            'user' => $user,
            // The newsroom's day, with its weekday: "sâmbătă, 13 decembrie 2026".
            'today' => $now instanceof CarbonImmutable ? $now->translatedFormat('l, j F Y') : '',
        ]);
    }
}
