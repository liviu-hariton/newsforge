<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Actions;

use App\Modules\Engagement\Models\Poll;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * One vote per reader account: the voter row is the lock, so a double click
 * or a second tab cannot vote twice. Counts are kept on the options.
 */
final readonly class CastVote
{
    /**
     * @param  list<int>  $optionIds
     * @return 'voted'|'closed'|'already'|'invalid'
     */
    public function handle(Poll $poll, int $readerId, array $optionIds): string
    {
        $optionIds = array_values(array_unique($optionIds));
        $valid = $poll->options()->whereKey($optionIds)->pluck('id')->all();
        $limit = $poll->multiple ? ($poll->max_choices ?? PHP_INT_MAX) : 1;

        if ($optionIds === [] || count($valid) !== count($optionIds) || count($optionIds) > $limit) {
            return 'invalid';
        }

        if (! $poll->isOpen()) {
            return 'closed';
        }

        try {
            DB::transaction(static function () use ($poll, $readerId, $optionIds): void {
                DB::table('poll_voters')->insert(['poll_id' => $poll->id, 'reader_id' => $readerId, 'created_at' => now()]);
                DB::table('poll_votes')->insert(array_map(static fn (int $id): array => ['poll_id' => $poll->id, 'option_id' => $id, 'reader_id' => $readerId, 'created_at' => now()], $optionIds));
                DB::table('poll_options')->whereIn('id', $optionIds)->increment('votes');
            });
        } catch (UniqueConstraintViolationException) {
            return 'already';
        }

        return 'voted';
    }
}
