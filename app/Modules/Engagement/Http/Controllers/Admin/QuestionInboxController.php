<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Engagement\Actions\AnswerQuestion;
use App\Modules\Engagement\Models\ReaderQuestion;
use App\Modules\Engagement\Settings\QuestionSettings;
use App\Modules\Planning\Contracts\Pitches;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Admin → Reader questions (questions.manage): read them, send one to the
 * planning board as an idea, mark one answered by a story (the reader is
 * told when they asked to be), or set it aside.
 */
final readonly class QuestionInboxController
{
    public function index(Request $request, Articles $articles, QuestionSettings $settings): View
    {
        $status = in_array($request->query('status'), [...ReaderQuestion::STATUSES, 'all'], true) ? (string) $request->query('status') : 'new';
        $query = ReaderQuestion::query();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $questions = $query->latest()->paginate(30)->withQueryString();
        $ids = [];

        foreach ($questions->getCollection() as $question) {
            foreach ([$question->article_id, $question->answer_article_id] as $id) {
                if ($id !== null) {
                    $ids[$id] = $id;
                }
            }
        }

        $counts = [];

        foreach (DB::table('reader_questions')->selectRaw('status, count(*) as total')->groupBy('status')->get() as $row) {
            if (is_string($row->status) && is_numeric($row->total)) {
                $counts[$row->status] = (int) $row->total;
            }
        }

        return view('engagement.questions.index', [
            'questions' => $questions,
            'stories' => collect($articles->many(array_values($ids)))->keyBy('id'),
            'status' => $status,
            'settings' => $settings,
            'counts' => $counts,
        ]);
    }

    public function plan(Request $request, Pitches $pitches, ReaderQuestion $question): RedirectResponse
    {
        abort_unless($question->status === 'new', 409);
        $user = $this->user($request);
        $angle = trim(implode("\n", array_filter([__('engagement.questions.from_reader', ['name' => $question->name ?? __('engagement.questions.anonymous')], $question->locale), $request->string('note')->trim()->value()])));
        $id = $pitches->pitch(Str::limit($question->question, 290, '…'), $angle, 'reader', $user->id);
        $question->forceFill(['status' => 'planned', 'planning_item_id' => $id, 'handled_by' => $user->id])->save();
        activity('questions')->causedBy($user)->performedOn($question)->withProperties(['planning_item_id' => $id])->log('question sent to planning');

        return back()->with('status', __('engagement.questions.planned'));
    }

    public function answer(Request $request, AnswerQuestion $answer, Articles $articles, ReaderQuestion $question): RedirectResponse
    {
        abort_if($question->status === 'answered', 409);
        $request->validateWithBag('answer'.$question->id, ['article_id' => ['required', 'integer', 'min:1']]);
        $story = $articles->find($request->integer('article_id'));

        if (! $story instanceof ArticleSummary) {
            return back()->withErrors(['article_id' => __('engagement.questions.no_story')], 'answer'.$question->id);
        }

        $told = $answer->handle($question, $story, $this->user($request));

        return back()->with('status', __($told ? 'engagement.questions.answered_told' : 'engagement.questions.answered'));
    }

    public function status(Request $request, ReaderQuestion $question): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::in(['new', 'dismissed'])]]);
        abort_if($question->status === 'answered' || $question->status === 'planned', 409);
        $question->forceFill(['status' => $request->string('status')->value(), 'handled_by' => $this->user($request)->id])->save();

        return back()->with('status', __($question->status === 'dismissed' ? 'engagement.questions.dismissed' : 'engagement.questions.restored'));
    }

    public function destroy(Request $request, ReaderQuestion $question): RedirectResponse
    {
        activity('questions')->causedBy($request->user())->withProperties(['id' => $question->id])->log('question deleted');
        $question->delete();

        return back()->with('status', __('engagement.questions.deleted'));
    }

    public function settings(Request $request, QuestionSettings $settings): RedirectResponse
    {
        $settings->enabled = $request->boolean('enabled');
        $settings->on_stories = $request->boolean('on_stories');
        $settings->save();
        activity('questions')->causedBy($request->user())->withProperties(['enabled' => $settings->enabled, 'on_stories' => $settings->on_stories])->log('question settings changed');

        return back()->with('status', __('engagement.questions.settings_saved'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
