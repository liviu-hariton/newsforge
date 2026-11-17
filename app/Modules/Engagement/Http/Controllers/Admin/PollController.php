<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Engagement\Models\Poll;
use App\Modules\Engagement\Models\PollOption;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Engagement → Polls: write the question and answers, close it, see the results. */
final class PollController
{
    public function index(): View
    {
        return view('engagement.admin.index', ['polls' => Poll::query()->with('options')->latest()->paginate(30)]);
    }

    public function create(): View
    {
        return view('engagement.admin.form', ['poll' => new Poll(['results' => 'after_vote', 'locale' => app()->getLocale()]), 'answers' => '', 'voters' => 0]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $user = $request->user();
        $poll = DB::transaction(function () use ($data, $user): Poll {
            $poll = Poll::query()->create([...$data['poll'], 'user_id' => $user instanceof User ? $user->id : null]);
            $this->syncOptions($poll, $data['answers']);

            return $poll;
        });

        return to_route('admin.polls.edit', $poll)->with('status', __('engagement.admin.saved'));
    }

    public function edit(Poll $poll): View
    {
        return view('engagement.admin.form', ['poll' => $poll->load('options'), 'answers' => $poll->options->pluck('label')->implode("\n"), 'voters' => DB::table('poll_voters')->where('poll_id', $poll->id)->count()]);
    }

    public function update(Request $request, Poll $poll): RedirectResponse
    {
        $data = $this->validated($request);
        $voted = DB::table('poll_voters')->where('poll_id', $poll->id)->exists();

        DB::transaction(function () use ($poll, $data, $voted): void {
            $poll->update($data['poll']);

            // Once people voted, the answers stay as they voted on them: only the wording can be fixed.
            if (! $voted) {
                $this->syncOptions($poll, $data['answers']);
            } else {
                foreach ($poll->options as $i => $option) {
                    if (isset($data['answers'][$i])) {
                        $option->update(['label' => $data['answers'][$i]]);
                    }
                }
            }
        });

        return back()->with('status', __($voted ? 'engagement.admin.saved_voted' : 'engagement.admin.saved'));
    }

    public function close(Poll $poll): RedirectResponse
    {
        $poll->update(['closed_at' => $poll->closed_at === null ? now() : null, 'closes_at' => $poll->closed_at === null ? $poll->closes_at : null]);

        return back()->with('status', __($poll->closed_at === null ? 'engagement.admin.reopened' : 'engagement.admin.closed'));
    }

    /** The polls the story editor's poll block offers. */
    public function choices(): JsonResponse
    {
        return response()->json(Poll::query()->latest()->limit(100)->get(['id', 'question', 'closed_at', 'closes_at'])->map(static fn (Poll $p): array => ['id' => $p->id, 'question' => $p->question, 'open' => $p->isOpen()])->values());
    }

    /** @return array{poll: array{question: string, locale: string, multiple: bool, max_choices: int|null, results: string, closes_at: CarbonImmutable|null}, answers: list<string>} */
    private function validated(Request $request): array
    {
        $request->validate([
            'question' => ['required', 'string', 'max:300'],
            'answers' => ['required', 'string', 'max:3000'],
            'multiple' => ['boolean'],
            'max_choices' => ['nullable', 'integer', 'min:2', 'max:20'],
            'results' => ['required', Rule::in(['after_vote', 'at_close'])],
            'closes_at' => ['nullable', 'date'],
            'locale' => ['required', Rule::in(config()->array('newsforge.editions.locales'))],
        ]);
        $answers = array_values(array_filter(array_map(static fn (string $line): string => mb_substr(trim($line), 0, 200), preg_split('/\R/u', $request->string('answers')->value()) ?: []), static fn (string $line): bool => $line !== ''));

        if (count($answers) < 2 || count($answers) > 20) {
            throw ValidationException::withMessages(['answers' => __('engagement.admin.answers_count')]);
        }

        return [
            'poll' => [
                'question' => $request->string('question')->trim()->value(),
                'locale' => $request->string('locale')->value(),
                'multiple' => $request->boolean('multiple'),
                'max_choices' => $request->boolean('multiple') && $request->filled('max_choices') ? $request->integer('max_choices') : null,
                'results' => $request->string('results')->value(),
                'closes_at' => $request->filled('closes_at') ? CarbonImmutable::parse($request->string('closes_at')->value(), config()->string('app.timezone')) : null,
            ],
            'answers' => $answers,
        ];
    }

    /** @param list<string> $answers */
    private function syncOptions(Poll $poll, array $answers): void
    {
        $poll->options()->delete();

        foreach ($answers as $i => $label) {
            PollOption::query()->create(['poll_id' => $poll->id, 'label' => $label, 'position' => $i]);
        }
    }
}
