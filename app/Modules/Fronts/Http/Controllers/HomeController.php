<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * The homepage. Until Phase 1 brings fronts and articles, a holding page
 * that names the newsroom and stays out of search indexes.
 */
final class HomeController
{
    public function __invoke(): View
    {
        return view('fronts.holding', ['newsroom' => config()->string('app.name')]);
    }
}
