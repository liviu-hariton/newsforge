<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Contracts;

use App\Modules\Taxonomy\Data\SlugMatch;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Renders the public page of one kind of record (articles, category fronts…). */
interface SlugHandler
{
    public function render(Request $request, SlugMatch $match): Response;
}
