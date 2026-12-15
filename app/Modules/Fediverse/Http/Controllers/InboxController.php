<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Http\Controllers;

use App\Modules\Fediverse\Actions\ReceiveActivity;
use App\Modules\Fediverse\Support\Accounts;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Where other servers post: an account's own inbox, or the shared one for the whole site. */
final readonly class InboxController
{
    public function __construct(private Accounts $accounts, private ReceiveActivity $receive) {}

    public function personal(Request $request, string $username): Response
    {
        $locale = $this->accounts->enabled() ? $this->accounts->locale($username) : null;
        abort_if($locale === null, 404);

        return response()->noContent($this->receive->handle($request, $locale));
    }

    public function shared(Request $request): Response
    {
        abort_unless($this->accounts->enabled(), 404);

        return response()->noContent($this->receive->handle($request, null));
    }
}
