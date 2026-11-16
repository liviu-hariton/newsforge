<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * Renders every admin component with illustrative data, in both themes, so a
 * change to the tokens or the kit can be checked in one place. Local only.
 */
final class ComponentKitController
{
    /** The invented demo newsroom ("Gazeta Deltei", Tulcea) from _docs/design. */
    private const array STORIES = [
        ['id' => 'GD-2026-01482', 'headline' => 'Consiliul Județean aprobă bugetul pentru digurile din Deltă', 'desk' => 'Local', 'author' => 'Ioana Mureșan', 'stage' => ['published', 'circle-check', 'Publicat']],
        ['id' => 'GD-2026-01481', 'headline' => 'Pescarii din Sulina cer amânarea prohibiției', 'desk' => 'Delta', 'author' => 'Ștefan Țurcanu', 'stage' => ['signoff', 'shield-check', 'Așteaptă aprobare']],
        ['id' => 'GD-2026-01480', 'headline' => 'Interviu: directorul Rezervației despre turismul de iarnă', 'desk' => 'Delta', 'author' => 'Andrei Popa', 'stage' => ['review', 'eye', 'La corectură']],
        ['id' => 'GD-2026-01479', 'headline' => 'Meciul de sâmbătă: Delta Tulcea – Oțelul, în direct', 'desk' => 'Sport', 'author' => 'Maria Ene', 'stage' => ['draft', 'pencil', 'Ciornă']],
        ['id' => 'GD-2026-01478', 'headline' => 'Comunicat retras la cererea sursei', 'desk' => 'Local', 'author' => 'Ioana Mureșan', 'stage' => ['stopped', 'circle-x', 'Oprit']],
    ];

    public function __invoke(Request $request): View
    {
        // Components read $errors from shared view data, so the sample error is shared.
        ViewFactory::share('errors', (new ViewErrorBag)->put('default', new MessageBag([
            'slug' => 'Adresa e deja folosită de articolul „Bugetul pe 2027”. Alege alta.',
        ])));

        return view('platform.kit', [
            'stories' => new LengthAwarePaginator(self::STORIES, 412, 25, 1, ['path' => $request->url()]),
        ]);
    }
}
