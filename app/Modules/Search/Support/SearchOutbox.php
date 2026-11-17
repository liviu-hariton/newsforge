<?php

declare(strict_types=1);

namespace App\Modules\Search\Support;

use App\Modules\Search\Contracts\ArticleSearch;
use App\Modules\Search\Jobs\ProcessSearchOutbox;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/**
 * Story changes the search index has not taken yet. A queued job applies
 * them after the commit and retries failures with a growing delay; the
 * scheduler sends whatever is left every minute, so no change is lost while
 * an engine is down.
 */
final readonly class SearchOutbox
{
    public function __construct(private ConnectionInterface $db) {}

    /** @param array<mixed> $articleIds anything not a positive number is ignored */
    public function push(array $articleIds): void
    {
        $articleIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $articleIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($articleIds === []) {
            return;
        }

        foreach (array_chunk($articleIds, 1000) as $chunk) {
            $this->db->table('search_outbox')->insert(array_map(static fn (int $id): array => ['article_id' => $id], $chunk));
        }

        dispatch(new ProcessSearchOutbox)->afterCommit();
    }

    /** Sends what is due; returns how many stories were brought up to date. */
    public function process(ArticleSearch $search, int $limit = 500): int
    {
        return $this->db->transaction(function () use ($search, $limit): int {
            $rows = $this->db->table('search_outbox')->whereRaw('available_at <= clock_timestamp()')->orderBy('id')->limit($limit)->lock('FOR UPDATE SKIP LOCKED')->get(['id', 'article_id', 'attempts']);
            $done = 0;

            foreach ($rows->groupBy('article_id') as $articleId => $group) {
                $ids = $group->pluck('id')->all();

                try {
                    $search->index((int) $articleId);
                    $this->db->table('search_outbox')->whereIn('id', $ids)->delete();
                    $done++;
                } catch (Throwable $throwable) {
                    $previous = $group->max('attempts');
                    $attempts = (is_numeric($previous) ? (int) $previous : 0) + 1;
                    $this->db->table('search_outbox')->whereIn('id', $ids)->update([
                        'attempts' => $attempts,
                        'last_error' => mb_substr($throwable->getMessage(), 0, 255),
                        'available_at' => now()->addSeconds(min(3600, 2 ** $attempts * 15)),
                    ]);
                }
            }

            return $done;
        });
    }
}
