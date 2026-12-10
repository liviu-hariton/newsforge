<?php

declare(strict_types=1);

namespace App\Modules\Audience\Http\Middleware;

use App\Modules\Audience\Contracts\ReaderAccounts;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages that exist only with reader accounts (signing in, My account, plans,
 * readers' listings): not found while the newsroom has accounts off. Other
 * modules use it by its alias, "reader.accounts".
 */
final readonly class ReaderAccountsOn
{
    public const string ALIAS = 'reader.accounts';

    public function __construct(private ReaderAccounts $accounts) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->accounts->enabled(), 404);

        return $next($request);
    }
}
