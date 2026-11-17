<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Actions;

use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\StoryWorkflow;
use App\Modules\Editorial\Models\Workflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves a workflow's stages, in order. Stages keep their ids; stories in a
 * removed stage move to the first remaining stage of the same kind (or the
 * first stage). A workflow needs a stage to write in and a ready stage.
 */
final readonly class SaveWorkflow
{
    /**
     * @param  array<string, string|null>  $name
     * @param  list<array{id: int|null, name: array<string, string|null>, kind: string, entry_role_ids: list<int>}>  $stages
     */
    public function handle(Workflow $workflow, array $name, array $stages): Workflow
    {
        $kinds = array_column($stages, 'kind');

        if (! in_array(StageKind::Ready->value, $kinds, true) || count(array_filter($kinds, static fn (string $kind): bool => $kind !== StageKind::Ready->value)) === 0) {
            throw ValidationException::withMessages(['stages' => __('editorial.workflows.needs_ready')]);
        }

        return DB::transaction(static function () use ($workflow, $name, $stages): Workflow {
            foreach ($name as $locale => $value) {
                is_string($value) && trim($value) !== '' ? $workflow->setTranslation('name', $locale, trim($value)) : $workflow->forgetTranslation('name', $locale);
            }

            $workflow->save();
            $kept = [];

            foreach ($stages as $position => $row) {
                $stage = $row['id'] !== null ? Stage::query()->where('workflow_id', $workflow->id)->find($row['id']) : null;
                $stage ??= new Stage(['workflow_id' => $workflow->id]);
                $stage->fill(['kind' => $row['kind'], 'entry_role_ids' => $row['entry_role_ids'] === [] ? null : $row['entry_role_ids'], 'position' => $position]);

                foreach ($row['name'] as $locale => $value) {
                    is_string($value) && trim($value) !== '' ? $stage->setTranslation('name', $locale, trim($value)) : $stage->forgetTranslation('name', $locale);
                }

                $stage->save();
                $kept[$stage->id] = $stage;
            }

            foreach (Stage::query()->where('workflow_id', $workflow->id)->whereNotIn('id', array_keys($kept))->get() as $removed) {
                $target = collect($kept)->first(static fn (Stage $stage): bool => $stage->kind === $removed->kind) ?? collect($kept)->first();
                StoryWorkflow::query()->where('stage_id', $removed->id)->update(['stage_id' => $target?->id]);
                $removed->delete();
            }

            return $workflow;
        });
    }
}
