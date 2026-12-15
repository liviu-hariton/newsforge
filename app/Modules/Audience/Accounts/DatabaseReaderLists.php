<?php

declare(strict_types=1);

namespace App\Modules\Audience\Accounts;

use App\Modules\Audience\Contracts\ReaderLists;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class DatabaseReaderLists implements ReaderLists
{
    public function isSaved(int $readerId, int $articleId): bool
    {
        return DB::table('saved_articles')->where('reader_id', $readerId)->where('article_id', $articleId)->exists();
    }

    public function save(int $readerId, int $articleId): void
    {
        DB::table('saved_articles')->insertOrIgnore(['reader_id' => $readerId, 'article_id' => $articleId, 'created_at' => now()]);
    }

    public function unsave(int $readerId, int $articleId): void
    {
        DB::table('saved_articles')->where('reader_id', $readerId)->where('article_id', $articleId)->delete();
    }

    public function saved(int $readerId, int $limit = 50, int $offset = 0): array
    {
        return $this->ints(DB::table('saved_articles')->where('reader_id', $readerId)->latest()->offset($offset)->limit($limit)->pluck('article_id')->all());
    }

    public function savedCount(int $readerId): int
    {
        return DB::table('saved_articles')->where('reader_id', $readerId)->count();
    }

    public function isFollowing(int $readerId, string $type, int $id): bool
    {
        return DB::table('follows')->where('reader_id', $readerId)->where('followable_type', $this->type($type))->where('followable_id', $id)->exists();
    }

    public function follow(int $readerId, string $type, int $id): void
    {
        DB::table('follows')->insertOrIgnore(['reader_id' => $readerId, 'followable_type' => $this->type($type), 'followable_id' => $id, 'created_at' => now()]);
    }

    public function unfollow(int $readerId, string $type, int $id): void
    {
        DB::table('follows')->where('reader_id', $readerId)->where('followable_type', $this->type($type))->where('followable_id', $id)->delete();
    }

    public function follows(int $readerId): array
    {
        $follows = ['author' => [], 'topic' => [], 'tag' => [], 'category' => []];

        foreach (DB::table('follows')->where('reader_id', $readerId)->oldest()->get(['followable_type', 'followable_id']) as $row) {
            $type = is_object($row) && is_string($row->followable_type ?? null) ? $row->followable_type : '';

            if (isset($follows[$type]) && is_numeric($row->followable_id ?? null)) {
                $follows[$type][] = (int) $row->followable_id;
            }
        }

        return $follows;
    }

    public function followers(array $followed): array
    {
        $query = DB::table('follows')->select('reader_id')->distinct();
        $any = false;

        foreach ($followed as $type => $ids) {
            if ($ids === []) {
                continue;
            }

            $any = true;
            $query->orWhere(static function (Builder $where) use ($type, $ids): void {
                $where->where('followable_type', $type)->whereIn('followable_id', $ids);
            });
        }

        if (! $any) {
            return [];
        }

        $readers = [];

        foreach ($query->pluck('reader_id') as $id) {
            if (is_numeric($id)) {
                $readers[] = (int) $id;
            }
        }

        return $readers;
    }

    public function recordRead(int $readerId, int $articleId): void
    {
        if (DB::table('readers')->where('id', $readerId)->value('history_enabled') !== true) {
            return;
        }

        DB::table('reading_history')->upsert([['reader_id' => $readerId, 'article_id' => $articleId, 'read_at' => now()]], ['reader_id', 'article_id'], ['read_at']);
    }

    public function history(int $readerId, int $limit = 50): array
    {
        return $this->ints(DB::table('reading_history')->where('reader_id', $readerId)->latest('read_at')->limit($limit)->pluck('article_id')->all());
    }

    public function clearHistory(int $readerId): void
    {
        DB::table('reading_history')->where('reader_id', $readerId)->delete();
    }

    private function type(string $type): string
    {
        return in_array($type, self::FOLLOWABLE, true) ? $type : throw new InvalidArgumentException('Not followable: '.$type);
    }

    /**
     * @param  array<mixed>  $values
     * @return list<int>
     */
    private function ints(array $values): array
    {
        return array_values(array_map(static fn (mixed $v): int => is_numeric($v) ? (int) $v : 0, $values));
    }
}
