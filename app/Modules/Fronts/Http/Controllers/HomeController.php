<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Http\Controllers;

use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Data\SlugMatch;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An edition's front page ("/", "/en"). Until fronts exist, a holding page
 * that names the newsroom and stays out of search indexes.
 */
final readonly class HomeController implements SlugHandler
{
    public function __construct(private Newsroom $newsroom) {}

    public function render(Request $request, SlugMatch $match): Response
    {
        return response()->view('fronts.holding', ['newsroom' => $this->newsroom->identity()->name]);
    }
}
