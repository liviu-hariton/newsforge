<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Engagement\Actions\CastVote;
use App\Modules\Engagement\Models\Poll;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A reader votes; back to the story, at the poll. */
final readonly class VoteController
{
    public function __invoke(Request $request, Poll $poll, ReaderAccounts $readers, ReaderPages $pages, Editions $editions, CastVote $vote): RedirectResponse
    {
        $back = $this->back($request->string('return')->value()).'#poll-'.$poll->id;
        abort_unless($readers->enabled(), 404); // votes need a reader account
        $reader = $readers->current();

        if (! $reader instanceof ReaderView) {
            return redirect()->to($pages->url('login', $editions->current()).'?next='.rawurlencode($this->back($request->string('return')->value(), false)));
        }

        $ids = array_values(array_filter(array_map(static fn (mixed $id): ?int => is_numeric($id) ? (int) $id : null, (array) $request->input('options', []))));
        $outcome = $vote->handle($poll, $reader->id, $ids);

        return redirect()->to($back)->with('poll_status.'.$poll->id, __('engagement.vote.'.$outcome));
    }

    /** Only this site's own paths. */
    private function back(string $path, bool $absolute = true): string
    {
        $safe = str_starts_with($path, '/') && ! str_starts_with($path, '//') && ! str_contains($path, '\\') && preg_match('/[\s\x00-\x1F#]/', $path) !== 1 ? $path : '/';

        return $absolute ? url($safe) : $safe;
    }
}
