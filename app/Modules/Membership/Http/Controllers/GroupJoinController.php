<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Actions\JoinGroup;
use App\Modules\Membership\Models\GroupInvite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The link in a group invitation: sign in (or create an account), then take the seat. */
final readonly class GroupJoinController
{
    public function __construct(private ReaderAccounts $readers, private ReaderPages $pages, private JoinGroup $join) {}

    public function show(Request $request, string $token): Response
    {
        $locale = $this->locale($request);
        $invite = $this->join->invite($token);
        $reader = $this->readers->current();

        if (! $reader instanceof ReaderView) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return response()->view('membership.public.group-join', [
            'invite' => $invite instanceof GroupInvite && $invite->isOpen() && $invite->group->isCurrent() ? $invite : null,
            'reader' => $reader,
            'login' => $this->pages->url('login', $locale),
            'register' => $this->pages->url('register', $locale),
            'result' => session('group_join'),
        ])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $this->locale($request);
        $reader = $this->readers->current();

        if (! $reader instanceof ReaderView) {
            $request->session()->put('url.intended', $request->fullUrl());

            return back();
        }

        return back()->with('group_join', $this->join->handle($token, $reader->id));
    }

    private function locale(Request $request): string
    {
        $locale = str_starts_with($request->path(), 'acces-grup') ? 'ro' : 'en';
        app()->setLocale($locale);

        return $locale;
    }
}
