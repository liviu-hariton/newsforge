<?php

declare(strict_types=1);

namespace App\Modules\Audience\Accounts;

use App\Modules\Audience\Contracts\ReaderGroups;
use App\Modules\Audience\Models\Reader;
use App\Modules\Audience\Models\ReaderGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class DatabaseReaderGroups implements ReaderGroups
{
    public function of(int $readerId): array
    {
        $reader = Reader::query()->find($readerId, ['id', 'email', 'email_verified_at']);

        if (! $reader instanceof Reader) {
            return [];
        }

        $ids = DB::table('reader_group_members')->where('reader_id', $readerId)->pluck('reader_group_id')->all();

        // Only a confirmed address proves the domain.
        if ($reader->email_verified_at !== null) {
            $ids = [...$ids, ...ReaderGroup::query()->where('email_domain', Str::lower(Str::after($reader->email, '@')))->pluck('id')->all()];
        }

        $ids = array_values(array_unique(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $ids)));
        sort($ids);

        return $ids;
    }

    public function all(): array
    {
        return array_values(ReaderGroup::query()->orderBy('name')->get(['id', 'name'])->map(static fn (ReaderGroup $g): array => ['id' => $g->id, 'name' => $g->name])->all());
    }
}
