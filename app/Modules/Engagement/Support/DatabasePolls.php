<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Support;

use App\Modules\Engagement\Contracts\Polls;
use App\Modules\Engagement\Data\PollView;
use App\Modules\Engagement\Models\Poll;
use App\Modules\Engagement\Models\PollOption;
use Illuminate\Support\Facades\DB;

final readonly class DatabasePolls implements Polls
{
    public function view(int $pollId, ?int $readerId): ?PollView
    {
        $poll = Poll::query()->with('options')->find($pollId);

        if (! $poll instanceof Poll) {
            return null;
        }

        $mine = $readerId === null ? [] : DB::table('poll_votes')->where('poll_id', $poll->id)->where('reader_id', $readerId)->pluck('option_id')->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)->all();
        $voted = $readerId !== null && DB::table('poll_voters')->where('poll_id', $poll->id)->where('reader_id', $readerId)->exists();
        $open = $poll->isOpen();
        $voters = DB::table('poll_voters')->where('poll_id', $poll->id)->count();
        $total = array_sum($poll->options->map(static fn (PollOption $o): int => $o->votes)->all());
        $showResults = ! $open || ($voted && $poll->results === 'after_vote');

        return new PollView(
            id: $poll->id,
            question: $poll->question,
            multiple: $poll->multiple,
            maxChoices: $poll->max_choices,
            open: $open,
            voted: $voted,
            showResults: $showResults,
            voters: $voters,
            closesAt: $poll->closes_at,
            options: array_values($poll->options->map(static fn (PollOption $o): array => [
                'id' => $o->id,
                'label' => $o->label,
                'votes' => $showResults ? $o->votes : 0,
                'percent' => $showResults && $total > 0 ? (int) round($o->votes * 100 / $total) : 0,
                'mine' => in_array($o->id, $mine, true),
            ])->all()),
        );
    }
}
