<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Actions;

use App\Modules\Editorial\Models\Check;
use App\Modules\Editorial\Models\Desk;
use Illuminate\Support\Facades\DB;

/**
 * Saves a desk: its names, workflow, members and editors, and its sign-off
 * checks. Checks keep their ids, so signed checks of stories in progress
 * stay signed; a removed check takes its sign-offs with it.
 */
final readonly class SaveDesk
{
    /**
     * @param  array{name: array<string, string|null>, description: array<string, string|null>, workflow_id: int, enforce_signoff: bool, is_active: bool, members: list<array{user_id: int, is_editor: bool}>, checks: list<array{id: int|null, label: array<string, string|null>, role_ids: list<int>}>}  $data
     */
    public function handle(Desk $desk, array $data): Desk
    {
        return DB::transaction(static function () use ($desk, $data): Desk {
            $desk->fill(['workflow_id' => $data['workflow_id'], 'enforce_signoff' => $data['enforce_signoff'], 'is_active' => $data['is_active']]);
            self::translate($desk, 'name', $data['name']);
            self::translate($desk, 'description', $data['description']);
            $desk->save();

            $members = [];

            foreach ($data['members'] as $member) {
                $members[$member['user_id']] = ['is_editor' => $member['is_editor']];
            }

            $desk->members()->sync($members);

            $kept = [];

            foreach ($data['checks'] as $position => $row) {
                $check = $row['id'] !== null ? Check::query()->where('desk_id', $desk->id)->find($row['id']) : null;
                $check ??= new Check(['desk_id' => $desk->id]);
                $check->fill(['role_ids' => $row['role_ids'] === [] ? null : $row['role_ids'], 'position' => $position]);
                self::translate($check, 'label', $row['label']);
                $check->save();
                $kept[] = $check->id;
            }

            Check::query()->where('desk_id', $desk->id)->whereNotIn('id', $kept)->delete();

            return $desk;
        });
    }

    /** @param array<string, string|null> $values */
    private static function translate(Desk|Check $model, string $field, array $values): void
    {
        foreach ($values as $locale => $value) {
            is_string($value) && trim($value) !== '' ? $model->setTranslation($field, $locale, trim($value)) : $model->forgetTranslation($field, $locale);
        }
    }
}
