@php($tz = config('app.timezone'))
<x-layouts.admin :title="__('engagement.questions.title')">
    <x-slot:subtitle>{{ __('engagement.questions.intro') }}</x-slot:subtitle>
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <nav class="nav nav-segmented mb-3" aria-label="{{ __('engagement.questions.filter') }}">
                @foreach ([...\App\Modules\Engagement\Models\ReaderQuestion::STATUSES, 'all'] as $option)
                    <a href="{{ route('admin.questions.index', ['status' => $option]) }}" @class(['nav-link', 'active' => $status === $option]) @if ($status === $option) aria-current="page" @endif>
                        {{ __('engagement.questions.statuses.'.$option) }}@if ($option !== 'all' && ($counts[$option] ?? 0) > 0) <span class="nf-num text-secondary">{{ $counts[$option] }}</span>@endif
                    </a>
                @endforeach
            </nav>

            <section class="card" aria-label="{{ __('engagement.questions.title') }}">
                @if ($questions->isEmpty())
                    <div class="card-body"><x-empty-state icon="message-question" :filtered="$status !== 'new'">{{ $status === 'new' ? __('engagement.questions.none') : __('engagement.questions.none_here') }}</x-empty-state></div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($questions as $question)
                            @php($from = $question->article_id ? ($stories[$question->article_id] ?? null) : null)
                            @php($answer = $question->answer_article_id ? ($stories[$question->answer_article_id] ?? null) : null)
                            <article class="list-group-item" aria-labelledby="q-{{ $question->id }}">
                                <p class="text-secondary small mb-1 nf-num">
                                    <time datetime="{{ $question->created_at->toIso8601String() }}">{{ $question->created_at->timezone($tz)->translatedFormat('j M Y, H:i') }}</time>
                                    · {{ $question->name ?? __('engagement.questions.anonymous') }}
                                    @if ($question->email) · <x-icon name="mail" :size="14" /> {{ __('engagement.questions.wants_answer') }}@endif
                                    @if ($from) · {{ __('engagement.questions.under') }} <a href="{{ $from->url }}" target="_blank" rel="noopener">{{ $from->headline }}</a>@endif
                                </p>
                                <p class="mb-2 nf-prewrap" id="q-{{ $question->id }}">{{ $question->question }}</p>

                                @if ($question->status === 'planned' && $question->planning_item_id)
                                    <p class="small mb-2"><x-status-badge tone="info">{{ __('engagement.questions.statuses.planned') }}</x-status-badge> <a href="{{ route('admin.planning.edit', $question->planning_item_id) }}">{{ __('engagement.questions.open_planning') }}</a></p>
                                @elseif ($question->status === 'answered')
                                    <p class="small mb-2"><x-status-badge tone="success">{{ __('engagement.questions.statuses.answered') }}</x-status-badge>@if ($answer) <a href="{{ $answer->url }}" target="_blank" rel="noopener">{{ $answer->headline }}</a>@endif</p>
                                @endif

                                <div class="d-flex flex-wrap align-items-start gap-2">
                                    @if ($question->status === 'new')
                                        <form method="POST" action="{{ route('admin.questions.plan', $question) }}">@csrf<button type="submit" class="btn btn-sm"><x-icon name="calendar-event" class="me-1" />{{ __('engagement.questions.plan') }}</button></form>
                                    @endif
                                    @if ($question->status !== 'answered')
                                        <form method="POST" action="{{ route('admin.questions.answer', $question) }}" class="d-flex gap-1">
                                            @csrf
                                            <label class="visually-hidden" for="answer-{{ $question->id }}">{{ __('engagement.questions.answer_label') }}</label>
                                            <input id="answer-{{ $question->id }}" name="article_id" type="number" min="1" inputmode="numeric" class="form-control form-control-sm nf-num nf-answer-input @error('article_id', 'answer'.$question->id) is-invalid @enderror" placeholder="{{ __('engagement.questions.answer_placeholder') }}" required>
                                            <button type="submit" class="btn btn-sm text-nowrap">{{ __('engagement.questions.answer') }}</button>
                                        </form>
                                    @endif
                                    @if (in_array($question->status, ['new', 'dismissed'], true))
                                        <form method="POST" action="{{ route('admin.questions.status', $question) }}">@csrf<input type="hidden" name="status" value="{{ $question->status === 'new' ? 'dismissed' : 'new' }}"><button type="submit" class="btn btn-sm btn-ghost-secondary">{{ $question->status === 'new' ? __('engagement.questions.dismiss') : __('engagement.questions.restore') }}</button></form>
                                    @endif
                                    <x-delete-button :action="route('admin.questions.destroy', $question)" :name="\Illuminate\Support\Str::limit($question->question, 40)" :question="__('engagement.questions.delete_confirm')" :confirm="__('engagement.questions.delete')" />
                                </div>
                                @error('article_id', 'answer'.$question->id)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </article>
                        @endforeach
                    </div>
                    @if ($questions->hasPages())<div class="card-footer">{{ $questions->links() }}</div>@endif
                @endif
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="questions-settings">
                <div class="card-header"><h2 class="card-title" id="questions-settings">{{ __('engagement.questions.settings') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.questions.settings') }}">
                        @csrf
                        @method('PUT')
                        <x-form.switch name="enabled" :label="__('engagement.questions.enabled')" :checked="$settings->enabled" :help="__('engagement.questions.enabled_help', ['url' => route('questions')])" />
                        <x-form.switch name="on_stories" :label="__('engagement.questions.on_stories')" :checked="$settings->on_stories" :help="__('engagement.questions.on_stories_help')" />
                        <button type="submit" class="btn btn-primary">{{ __('engagement.questions.save') }}</button>
                    </form>
                    <p class="small text-secondary mt-3 mb-0">{{ __('engagement.questions.privacy', ['days' => \App\Modules\Engagement\Console\PruneQuestionsCommand::DAYS]) }}</p>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
