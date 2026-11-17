<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Http\Controllers;

use App\Modules\Editorial\Actions\SaveWorkflow;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\Workflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/** Settings → Desks → a workflow: its stages, in order. */
final class WorkflowController
{
    public function edit(Workflow $workflow): View
    {
        return view('editorial.workflows.form', [
            'workflow' => $workflow,
            'stages' => old('stages', $workflow->stages()->get()->map(static fn (Stage $stage): array => [
                'id' => $stage->id,
                'name' => $stage->getTranslations('name'),
                'kind' => $stage->kind->value,
                'entry_role_ids' => array_map(strval(...), $stage->entry_role_ids ?? []),
            ])->all()),
            'kinds' => StageKind::cases(),
            'roles' => Role::query()->orderBy('id')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, SaveWorkflow $save, Workflow $workflow): RedirectResponse
    {
        $request->validate([
            'name.*' => ['nullable', 'string', 'max:120'],
            'stages' => ['required', 'array', 'min:2', 'max:12'],
            'stages.*.id' => ['nullable', 'integer'],
            'stages.*.name' => ['required', 'array'],
            'stages.*.name.*' => ['nullable', 'string', 'max:60'],
            'stages.*.kind' => ['required', Rule::enum(StageKind::class)],
            'stages.*.entry_role_ids' => ['array'],
            'stages.*.entry_role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $stages = [];

        foreach ((array) $request->input('stages') as $row) {
            if (! is_array($row)) {
                continue;
            }

            $stages[] = [
                'id' => is_numeric($row['id'] ?? null) ? (int) $row['id'] : null,
                'name' => $this->strings($row['name'] ?? []),
                'kind' => is_string($row['kind'] ?? null) ? $row['kind'] : StageKind::Editing->value,
                'entry_role_ids' => array_values(array_map(intval(...), array_filter((array) ($row['entry_role_ids'] ?? []), is_numeric(...)))),
            ];
        }

        $save->handle($workflow, $this->strings($request->input('name', [])), $stages);

        return to_route('admin.editorial.workflows.edit', $workflow)->with('status', __('editorial.workflows.saved'));
    }

    /** @return array<string, string|null> locale => text */
    private function strings(mixed $values): array
    {
        $out = [];

        foreach ((array) $values as $locale => $value) {
            $out[(string) $locale] = is_string($value) ? $value : null;
        }

        return $out;
    }
}
