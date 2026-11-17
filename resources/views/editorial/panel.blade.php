@php
    use App\Modules\Editorial\Data\StageKind;
    $current = $state->stage;
    $next = $stages->first(fn ($stage) => $stage->position > ($current->position ?? -1) && $moves->has($stage->id));
    $earlier = $stages->filter(fn ($stage) => $stage->position < ($current->position ?? 0) && $moves->has($stage->id));
    $tz = config('app.timezone');
@endphp
<section class="nf-panel__group nf-workflow" aria-labelledby="workflow-title">
    <h3 class="h5 d-flex align-items-center justify-content-between" id="workflow-title">
        {{ __('editorial.panel.title') }}
        @if ($live)<x-stage-badge :kind="$story->status === App\Modules\Content\Data\ArticleStatus::Published ? 'published' : 'ready'">{{ $story->status->label() }}</x-stage-badge>@endif
    </h3>

    <ol class="nf-stepper" aria-label="{{ __('editorial.panel.stages') }}">
        @foreach ($stages as $stage)
            <li @class(['nf-stepper__step', 'is-done' => $stage->position < ($current->position ?? 0), 'is-current' => $stage->id === $current?->id]) @if ($stage->id === $current?->id) aria-current="step" @endif>{{ $stage->label() }}</li>
        @endforeach
    </ol>

    @if ($canWork && ! $live)
        @if ($next)
            <button type="submit" form="wf-move-{{ $next->id }}" class="btn btn-primary w-100 mb-2">
                {{ $next->kind === StageKind::Signoff ? __('editorial.panel.send_signoff') : __('editorial.panel.move_to', ['stage' => $next->label()]) }}
            </button>
        @endif
        @if ($earlier->isNotEmpty())
            <details class="nf-workflow__back mb-2" @if ($errors->has('note')) open @endif>
                <summary class="small">{{ __('editorial.panel.send_back') }}</summary>
                <label class="form-label small mt-2" for="wf-back-stage">{{ __('editorial.panel.back_to') }}</label>
                <select id="wf-back-stage" name="stage_id" form="wf-back" class="form-select form-select-sm mb-2">
                    @foreach ($earlier->reverse() as $stage)<option value="{{ $stage->id }}">{{ $stage->label() }}</option>@endforeach
                </select>
                <label class="form-label small" for="wf-back-note">{{ __('editorial.panel.back_note') }}</label>
                <textarea id="wf-back-note" name="note" form="wf-back" rows="3" maxlength="2000" class="form-control form-control-sm @error('note') is-invalid @enderror" required></textarea>
                @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <button type="submit" form="wf-back" class="btn btn-sm mt-2">{{ __('editorial.panel.send_back_button') }}</button>
            </details>
        @endif
    @endif
    @error('stage')<div class="alert alert-warning small py-2" role="alert">{{ $message }}</div>@enderror

    <div class="mb-3">
        <label class="form-label small" for="wf-desk">{{ __('editorial.panel.desk') }}</label>
        <div class="input-group input-group-sm">
            <select id="wf-desk" name="desk_id" form="wf-desk-form" class="form-select" @disabled(! $canWork)>
                @foreach ($desks as $desk)<option value="{{ $desk->id }}" @selected($desk->id === $state->desk_id)>{{ $desk->label() }}</option>@endforeach
            </select>
            @if ($canWork)<button type="submit" form="wf-desk-form" class="btn">{{ __('editorial.panel.change_desk') }}</button>@endif
        </div>
    </div>

    @if ($checks !== [])
        <div class="mb-3">
            <h4 class="small fw-semibold mb-1">{{ __('editorial.panel.signoff', ['done' => $signed, 'total' => count($checks)]) }}</h4>
            <ul class="list-unstyled nf-checks mb-0">
                @foreach ($checks as ['check' => $check, 'signoff' => $signoff, 'canSign' => $canSign, 'canWithdraw' => $canWithdraw])
                    <li @class(['nf-checks__item', 'is-signed' => $signoff])>
                        <x-icon :name="$signoff ? 'circle-check' : 'clock'" :size="16" @class(['flex-shrink-0', 'text-success' => $signoff, 'text-secondary' => ! $signoff]) />
                        <div class="flex-fill">
                            <div>{{ $check->text() }}</div>
                            @if ($signoff)
                                <div class="small text-secondary">{{ __('editorial.panel.signed_by', ['name' => $signoff->user?->name ?? '—', 'date' => $signoff->created_at->timezone($tz)->translatedFormat('j M, H:i')]) }}</div>
                            @endif
                        </div>
                        @if ($signoff && $canWithdraw && ! $live)
                            <button type="submit" form="wf-withdraw-{{ $check->id }}" class="btn btn-sm btn-ghost-secondary">{{ __('editorial.panel.withdraw') }}</button>
                        @elseif (! $signoff && $canSign && ! $live)
                            <button type="submit" form="wf-sign-{{ $check->id }}" class="btn btn-sm">{{ __('editorial.panel.sign') }}</button>
                        @endif
                    </li>
                @endforeach
            </ul>
            @error('check')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
    @endif

    <div class="mb-2">
        <h4 class="small fw-semibold mb-1">{{ __('editorial.panel.notes') }}</h4>
        @foreach ($notes as $note)
            <div class="nf-note">
                <div class="small text-secondary">{{ $note->user?->name ?? '—' }} · {{ $note->created_at->timezone($tz)->translatedFormat('j M, H:i') }}</div>
                <div class="small">{{ $note->body }}</div>
                @if ($canWork)<button type="submit" form="wf-resolve-{{ $note->id }}" class="btn btn-link btn-sm p-0">{{ __('editorial.panel.resolve') }}</button>@endif
            </div>
        @endforeach
        @if ($canWork)
            <label class="visually-hidden" for="wf-note">{{ __('editorial.panel.new_note') }}</label>
            <textarea id="wf-note" name="body" form="wf-note-form" rows="2" maxlength="5000" class="form-control form-control-sm" placeholder="{{ __('editorial.panel.note_placeholder') }}"></textarea>
            <button type="submit" form="wf-note-form" class="btn btn-sm mt-1">{{ __('editorial.panel.add_note') }}</button>
        @endif
    </div>

    @if ($history->isNotEmpty())
        <details class="small">
            <summary>{{ __('editorial.panel.history') }}</summary>
            <ol class="list-unstyled mt-2 mb-0 nf-workflow__history">
                @foreach ($history as $step)
                    <li>
                        <span class="text-secondary nf-num">{{ $step->created_at->timezone($tz)->translatedFormat('j M, H:i') }}</span>
                        {{ __('editorial.events.'.$step->event, ['name' => $step->user?->name ?? '—', 'stage' => $step->to?->label() ?? '—', 'note' => $step->note ?? '']) }}
                        @if ($step->event === 'moved' && $step->note)<div class="text-secondary">„{{ $step->note }}”</div>@endif
                    </li>
                @endforeach
            </ol>
        </details>
    @endif
</section>
