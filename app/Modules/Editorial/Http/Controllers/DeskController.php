<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Http\Controllers;

use App\Models\User;
use App\Modules\Editorial\Actions\SaveDesk;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\Workflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/** Settings → Desks: the newsroom's desks, their members, workflows and sign-offs. */
final class DeskController
{
    public function index(): View
    {
        $counts = DB::table('story_workflow')->selectRaw('desk_id, count(*) as n')->groupBy('desk_id')->pluck('n', 'desk_id')->all();

        return view('editorial.desks.index', [
            'desks' => Desk::query()->with(['workflow', 'checks'])->withCount('members')->orderBy('position')->orderBy('id')->get(),
            'workflows' => Workflow::query()->withCount('stages')->orderBy('id')->get(),
            'counts' => $counts,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Desk(['enforce_signoff' => true, 'is_active' => true, 'workflow_id' => Workflow::query()->min('id')]));
    }

    public function store(Request $request, SaveDesk $save): RedirectResponse
    {
        $max = Desk::query()->max('position');
        $desk = $save->handle(new Desk(['position' => (is_numeric($max) ? (int) $max : 0) + 1]), $this->validated($request));

        return to_route('admin.editorial.desks.edit', $desk)->with('status', __('editorial.desks.saved'));
    }

    public function edit(Desk $desk): View
    {
        return $this->form($desk->load(['members', 'checks']));
    }

    public function update(Request $request, SaveDesk $save, Desk $desk): RedirectResponse
    {
        $save->handle($desk, $this->validated($request));

        return to_route('admin.editorial.desks.edit', $desk)->with('status', __('editorial.desks.saved'));
    }

    private function form(Desk $desk): View
    {
        return view('editorial.desks.form', [
            'desk' => $desk,
            'workflows' => Workflow::query()->orderBy('id')->get(),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'roles' => Role::query()->orderBy('id')->get(['id', 'name']),
            'members' => $desk->exists ? DB::table('desk_user')->where('desk_id', $desk->id)->get(['user_id', 'is_editor'])->map(static fn (object $row): array => ['user_id' => is_numeric($row->user_id ?? null) ? (string) $row->user_id : '', 'is_editor' => (bool) ($row->is_editor ?? false)])->values()->all() : [],
        ]);
    }

    /**
     * @return array{name: array<string, string|null>, description: array<string, string|null>, workflow_id: int, enforce_signoff: bool, is_active: bool, members: list<array{user_id: int, is_editor: bool}>, checks: list<array{id: int|null, label: array<string, string|null>, role_ids: list<int>}>}
     */
    private function validated(Request $request): array
    {
        $request->merge([
            'members' => array_values(array_filter((array) $request->input('members', []), static fn (mixed $row): bool => is_array($row) && is_numeric($row['user_id'] ?? null))),
            'checks' => array_values(array_filter((array) $request->input('checks', []), static fn (mixed $row): bool => is_array($row) && is_array($row['label'] ?? null) && array_filter($row['label']) !== [])),
        ]);

        $request->validate([
            'name' => ['required', 'array'],
            'name.*' => ['nullable', 'string', 'max:120'],
            'description.*' => ['nullable', 'string', 'max:500'],
            'workflow_id' => ['required', 'integer', 'exists:workflows,id'],
            'members' => ['array', 'max:300'],
            'members.*.user_id' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'checks' => ['array', 'max:20'],
            'checks.*.id' => ['nullable', 'integer'],
            'checks.*.label.*' => ['nullable', 'string', 'max:160'],
            'checks.*.role_ids' => ['array'],
            'checks.*.role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $default = array_key_first(array_filter((array) $request->input('name', []), is_string(...)));
        abort_if($default === null, 422);

        $members = [];

        foreach ((array) $request->input('members') as $row) {
            if (is_array($row) && is_numeric($row['user_id'] ?? null)) {
                $members[] = ['user_id' => (int) $row['user_id'], 'is_editor' => filter_var($row['is_editor'] ?? false, FILTER_VALIDATE_BOOL)];
            }
        }

        $checks = [];

        foreach ((array) $request->input('checks') as $row) {
            if (is_array($row)) {
                $checks[] = [
                    'id' => is_numeric($row['id'] ?? null) ? (int) $row['id'] : null,
                    'label' => $this->strings($row['label'] ?? []),
                    'role_ids' => array_values(array_map(intval(...), array_filter((array) ($row['role_ids'] ?? []), is_numeric(...)))),
                ];
            }
        }

        return [
            'name' => $this->strings($request->input('name', [])),
            'description' => $this->strings($request->input('description', [])),
            'workflow_id' => $request->integer('workflow_id'),
            'enforce_signoff' => $request->boolean('enforce_signoff'),
            'is_active' => $request->boolean('is_active'),
            'members' => $members,
            'checks' => $checks,
        ];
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
