<?php

declare(strict_types=1);

namespace App\Modules\Audience\Http\Middleware;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Audience\Support\ReaderLocale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Account pages: a reader who is not signed in goes to sign in, and comes back after. */
final readonly class SignedInReader
{
    public function __construct(private ReaderAccounts $accounts, private ReaderPages $pages, private ReaderLocale $locale) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->accounts->current() instanceof ReaderView) {
            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()->to($this->pages->url('login', $this->locale->resolve($request)));
        }

        return $next($request);
    }
}
