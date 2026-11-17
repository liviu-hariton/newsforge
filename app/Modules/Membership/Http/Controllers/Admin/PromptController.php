<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Admin;

use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Models\Donation;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Prompt;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\Terms;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Members → Prompts: the asks at the end of stories, and how each did (shown, clicked, joined or gave). */
final class PromptController
{
    public function index(): View
    {
        $joined = Membership::query()->toBase()->whereNotNull('prompt_id')->where('status', '!=', MembershipStatus::Pending->value)->selectRaw('prompt_id, count(*) as total')->groupBy('prompt_id')->pluck('total', 'prompt_id')->all();
        $gave = Donation::query()->toBase()->whereNotNull('prompt_id')->whereIn('status', ['paid', 'active', 'cancelled'])->selectRaw('prompt_id, count(*) as total')->groupBy('prompt_id')->pluck('total', 'prompt_id')->all();

        return view('membership.admin.prompts.index', ['prompts' => Prompt::query()->orderByDesc('is_active')->orderByDesc('priority')->orderBy('id')->get(), 'joined' => $joined, 'gave' => $gave]);
    }

    public function create(Editions $editions, Terms $terms): View
    {
        return $this->form(new Prompt(['kind' => 'membership', 'locale' => $editions->default(), 'audience' => 'non_members', 'every_days' => 3, 'is_active' => true]), $editions, $terms);
    }

    public function store(Request $request, Editions $editions): RedirectResponse
    {
        $prompt = Prompt::query()->create($this->validated($request, $editions));

        return to_route('admin.membership.prompts.edit', $prompt)->with('status', __('membership.admin.prompt_saved'));
    }

    public function edit(Prompt $prompt, Editions $editions, Terms $terms): View
    {
        return $this->form($prompt, $editions, $terms);
    }

    public function update(Request $request, Prompt $prompt, Editions $editions): RedirectResponse
    {
        $prompt->update($this->validated($request, $editions));

        return to_route('admin.membership.prompts.edit', $prompt)->with('status', __('membership.admin.prompt_saved'));
    }

    public function destroy(Prompt $prompt): RedirectResponse
    {
        $prompt->delete();

        return to_route('admin.membership.prompts.index')->with('status', __('membership.admin.prompt_deleted'));
    }

    private function form(Prompt $prompt, Editions $editions, Terms $terms): View
    {
        return view('membership.admin.prompts.form', [
            'prompt' => $prompt,
            'editions' => $editions->enabled(),
            'categories' => $terms->categoryTree($prompt->locale),
            'lists' => DB::table('newsletter_lists')->whereNull('archived_at')->orderBy('name')->get(['id', 'name', 'locale']),
        ]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Editions $editions): array
    {
        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::in(Prompt::KINDS)],
            'locale' => ['required', Rule::in($editions->enabled())],
            'headline' => ['required', 'string', 'max:160'],
            'text' => ['nullable', 'string', 'max:500'],
            'button' => ['required', 'string', 'max:60'],
            'newsletter_list_id' => ['nullable', 'required_if:kind,newsletter', 'integer', 'exists:newsletter_lists,id'],
            'audience' => ['required', Rule::in(Prompt::AUDIENCES)],
            'category_ids' => ['array'],
            'category_ids.*' => ['integer'],
            'every_days' => ['required', 'integer', 'between:0,90'],
            'priority' => ['nullable', 'integer', 'between:-100,100'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ]);

        return [
            'name' => $request->string('name')->value(),
            'kind' => $request->string('kind')->value(),
            'locale' => $request->string('locale')->value(),
            'headline' => $request->string('headline')->value(),
            'button' => $request->string('button')->value(),
            'audience' => $request->string('audience')->value(),
            'text' => $request->filled('text') ? $request->string('text')->value() : null,
            'newsletter_list_id' => $request->string('kind')->value() === 'newsletter' ? $request->integer('newsletter_list_id') : null,
            'category_ids' => array_values(array_unique(array_map(static fn (mixed $v): int => is_numeric($v) ? (int) $v : 0, (array) $request->input('category_ids', [])))),
            'every_days' => $request->integer('every_days'),
            'priority' => $request->integer('priority'),
            'is_active' => $request->boolean('is_active'),
            'starts_at' => $request->filled('starts_at') ? $request->string('starts_at')->value() : null,
            'ends_at' => $request->filled('ends_at') ? $request->string('ends_at')->value() : null,
        ];
    }
}
