@php
    $tz = config('app.timezone');
    $live = $coverage?->isLive() ?? false;
@endphp
<x-layouts.admin :title="$story->headline">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('content.articles.title') => route('admin.content.articles.index'), $story->headline => $story->editUrl, __('live.console.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>
        @if ($live)<span class="badge bg-red text-white me-1">{{ __('live.public.live') }}</span>@elseif ($coverage?->ended_at)<span class="badge bg-secondary-lt me-1">{{ __('live.public.ended') }}</span>@endif
        {{ trans_choice('live.public.count', $count, ['count' => $count]) }}
        @if ($url) · <a href="{{ $url }}" target="_blank" rel="noopener">{{ __('live.console.view') }}</a>@endif
    </x-slot:subtitle>
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            @if ($coverage)
                <form method="POST" action="{{ route('admin.live.posts.store', $story->id) }}" class="card mb-3 nf-live-compose" novalidate x-data x-on:keydown.meta.enter.prevent="$el.requestSubmit()" x-on:keydown.ctrl.enter.prevent="$el.requestSubmit()">
                    @csrf
                    <div class="card-body">
                        <x-form.field name="headline" :label="__('live.console.headline')" maxlength="200" :help="__('live.console.headline_help')" />
                        <x-form.field name="body" type="textarea" rows="4" :label="__('live.console.body')" required autofocus maxlength="5000" />
                        <div class="row g-2 align-items-end">
                            <div class="col-sm-4">
                                <x-form.field name="flag" type="select" :label="__('live.console.flag')">
                                    <option value="">{{ __('live.console.no_flag') }}</option>
                                    @foreach ($flags as $flag)<option value="{{ $flag->value }}">{{ $flag->label() }}</option>@endforeach
                                </x-form.field>
                            </div>
                            <div class="col-sm-8"><x-form.field name="byline" :label="__('live.console.byline')" maxlength="160" :placeholder="auth()->user()?->name" :help="__('live.console.byline_help')" /></div>
                        </div>
                        <div class="d-flex flex-wrap gap-3">
                            <label class="form-check"><input type="checkbox" class="form-check-input" name="is_key" value="1"><span class="form-check-label">{{ __('live.console.key') }}</span></label>
                            <label class="form-check"><input type="checkbox" class="form-check-input" name="is_pinned" value="1"><span class="form-check-label">{{ __('live.console.pin') }}</span></label>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <span class="small text-secondary">{{ __('live.console.shortcut') }}</span>
                        <button type="submit" class="btn btn-primary">{{ __('live.console.post') }}</button>
                    </div>
                </form>

                <section class="card" aria-labelledby="posts-title">
                    <div class="card-header"><h2 class="card-title" id="posts-title">{{ __('live.console.posts') }}</h2></div>
                    <div class="list-group list-group-flush">
                        @forelse ($posts as $post)
                            <div class="list-group-item">
                                <div class="d-flex gap-3">
                                    <div class="nf-num text-secondary small" style="min-width: 3rem">{{ $post->published_at->timezone($tz)->format('H:i') }}</div>
                                    <div class="flex-fill">
                                        <div class="d-flex flex-wrap gap-1 mb-1">
                                            @if ($post->is_pinned)<span class="badge bg-primary-lt">{{ __('live.console.pinned') }}</span>@endif
                                            @if ($post->is_key)<span class="badge bg-azure-lt">{{ __('live.console.key') }}</span>@endif
                                            @if ($post->flag)<span class="badge bg-red-lt">{{ $post->flag->label() }}</span>@endif
                                        </div>
                                        @if ($post->headline)<div class="fw-semibold">{{ $post->headline }}</div>@endif
                                        <div class="small" style="white-space: pre-line">{{ $post->body }}</div>
                                        <div class="small text-secondary mt-1">{{ $post->byline ?? $post->user?->name }}@if ($post->edited_at) · {{ __('live.public.edited') }}@endif</div>
                                        <details class="mt-2">
                                            <summary class="small">{{ __('live.console.edit') }}</summary>
                                            <form method="POST" action="{{ route('admin.live.posts.update', [$story->id, $post]) }}" class="mt-2" novalidate>
                                                @csrf @method('PUT')
                                                <input class="form-control form-control-sm mb-2" name="headline" value="{{ $post->headline }}" maxlength="200" aria-label="{{ __('live.console.headline') }}">
                                                <textarea class="form-control form-control-sm mb-2" name="body" rows="3" maxlength="5000" required aria-label="{{ __('live.console.body') }}">{{ $post->body }}</textarea>
                                                <div class="d-flex flex-wrap gap-3 align-items-center">
                                                    <select name="flag" class="form-select form-select-sm w-auto" aria-label="{{ __('live.console.flag') }}">
                                                        <option value="">{{ __('live.console.no_flag') }}</option>
                                                        @foreach ($flags as $flag)<option value="{{ $flag->value }}" @selected($post->flag === $flag)>{{ $flag->label() }}</option>@endforeach
                                                    </select>
                                                    <input type="hidden" name="byline" value="{{ $post->byline }}">
                                                    <label class="form-check mb-0"><input type="checkbox" class="form-check-input" name="is_key" value="1" @checked($post->is_key)><span class="form-check-label">{{ __('live.console.key') }}</span></label>
                                                    <label class="form-check mb-0"><input type="checkbox" class="form-check-input" name="is_pinned" value="1" @checked($post->is_pinned)><span class="form-check-label">{{ __('live.console.pin') }}</span></label>
                                                    <button type="submit" class="btn btn-sm">{{ __('live.console.save') }}</button>
                                                    @if ($canRun)<button type="submit" form="delete-post-{{ $post->id }}" class="btn btn-sm btn-ghost-danger">{{ __('live.console.delete') }}</button>@endif
                                                </div>
                                            </form>
                                            @if ($canRun)
                                                <form method="POST" action="{{ route('admin.live.posts.destroy', [$story->id, $post]) }}" id="delete-post-{{ $post->id }}" data-confirm="{{ __('live.console.delete_confirm') }}" data-confirm-button="{{ __('live.console.delete') }}">@csrf @method('DELETE')</form>
                                            @endif
                                        </details>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="list-group-item text-secondary">{{ __('live.console.no_posts') }}</div>
                        @endforelse
                    </div>
                </section>
            @else
                <x-empty-state icon="broadcast" :title="__('live.console.not_started')" :description="__('live.console.not_started_help')" />
            @endif
        </div>

        <div class="col-12 col-xl-4">
            @if ($canRun)
                <section class="card mb-3" aria-labelledby="coverage-title">
                    <div class="card-header"><h2 class="card-title" id="coverage-title">{{ __('live.console.coverage') }}</h2></div>
                    <div class="card-body">
                        @if (! $coverage || ! $coverage->started_at)
                            <form method="POST" action="{{ route('admin.live.start', $story->id) }}">@csrf<button type="submit" class="btn btn-primary w-100"><x-icon name="broadcast" class="me-1" />{{ __('live.console.start') }}</button></form>
                        @elseif ($live)
                            <p class="small text-secondary">{{ __('live.console.since', ['time' => $coverage->started_at->timezone($tz)->translatedFormat('j M, H:i')]) }}</p>
                            <form method="POST" action="{{ route('admin.live.end', $story->id) }}" data-confirm="{{ __('live.console.end_confirm') }}" data-confirm-button="{{ __('live.console.end') }}">@csrf<button type="submit" class="btn w-100">{{ __('live.console.end') }}</button></form>
                        @else
                            <p class="small text-secondary">{{ __('live.console.ended_at', ['time' => $coverage->ended_at?->timezone($tz)->translatedFormat('j M, H:i')]) }}</p>
                            <form method="POST" action="{{ route('admin.live.end', $story->id) }}">@csrf<input type="hidden" name="resume" value="1"><button type="submit" class="btn w-100">{{ __('live.console.resume') }}</button></form>
                        @endif
                    </div>
                </section>
                @if ($coverage)
                    <form method="POST" action="{{ route('admin.live.summary', $story->id) }}" class="card" novalidate>
                        @csrf
                        <div class="card-body">
                            <x-form.field name="summary" type="textarea" rows="5" :label="__('live.console.summary')" :value="$coverage->summary" :help="__('live.console.summary_help')" maxlength="2000" />
                            <x-form.field name="wrapup_url" type="url" :label="__('live.console.wrapup')" :value="$coverage->wrapup_url" :help="__('live.console.wrapup_help')" />
                        </div>
                        <div class="card-footer text-end"><button type="submit" class="btn">{{ __('live.console.save') }}</button></div>
                    </form>
                @endif
            @endif
        </div>
    </div>
</x-layouts.admin>
