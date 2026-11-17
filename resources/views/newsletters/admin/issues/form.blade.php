@php
    $tz = config('app.timezone');
    $heading = $issue->exists ? $issue->subject : __('newsletters.admin.new_issue');
    $editable = ! $issue->exists || in_array($issue->status, ['draft', 'scheduled'], true);
@endphp
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('newsletters.admin.issues') => route('admin.newsletters.issues.index'), $heading]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ $list->name }} · {{ trans_choice('newsletters.admin.subscriber_count', $subscribers, ['count' => $subscribers]) }}</x-slot:subtitle>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-xl-7">
            <form method="POST" action="{{ $issue->exists ? route('admin.newsletters.issues.update', $issue) : route('admin.newsletters.issues.store') }}" class="card" novalidate>
                @csrf @if ($issue->exists) @method('PUT') @else <input type="hidden" name="list_id" value="{{ $list->id }}"> @endif
                <fieldset class="card-body" @disabled(! $editable)>
                    <x-form.field name="subject" :label="__('newsletters.admin.subject')" :value="$issue->subject" required maxlength="200" />
                    <x-form.field name="preheader" :label="__('newsletters.admin.preheader')" :value="$issue->preheader" :help="__('newsletters.admin.preheader_help')" maxlength="200" />
                    <x-form.field name="intro" type="textarea" rows="5" :label="__('newsletters.admin.intro')" :value="$issue->intro" :help="__('newsletters.admin.intro_help')" />
                    <x-form.field name="article_ids[]" id="f-article_ids" type="select" :label="__('newsletters.admin.stories')" :help="__('newsletters.admin.stories_help')" multiple size="12">
                        @foreach ($stories as $story)<option value="{{ $story->id }}" @selected(in_array($story->id, $issue->article_ids ?? [], true))>{{ $story->publishedAt->timezone($tz)->translatedFormat('j M') }} · {{ $story->headline }}</option>@endforeach
                    </x-form.field>
                </fieldset>
                @if ($editable)<div class="card-footer"><button type="submit" class="btn btn-primary">{{ __('newsletters.admin.save_draft') }}</button></div>@endif
            </form>
        </div>
        <div class="col-12 col-xl-5">
            @if ($issue->exists)
                <section class="card mb-3" aria-labelledby="issue-send">
                    <div class="card-header"><h2 class="card-title" id="issue-send">{{ __('newsletters.admin.sending') }}</h2></div>
                    <div class="card-body">
                        <p class="mb-3">{{ __('newsletters.admin.issue_statuses.'.$issue->status) }}@if ($issue->scheduled_at && $issue->status === 'scheduled') · {{ $issue->scheduled_at->timezone($tz)->translatedFormat('j M Y, H:i') }}@endif @if (in_array($issue->status, ['sending', 'sent'], true)) · {{ $issue->delivered }} / {{ $issue->recipients }}@endif</p>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <a href="{{ route('admin.newsletters.issues.preview', $issue) }}" class="btn" target="_blank" rel="noopener">{{ __('newsletters.admin.preview') }}</a>
                            <form method="POST" action="{{ route('admin.newsletters.issues.test', $issue) }}">@csrf<button type="submit" class="btn">{{ __('newsletters.admin.send_test') }}</button></form>
                        </div>
                        @if ($issue->status === 'draft')
                            <form method="POST" action="{{ route('admin.newsletters.issues.schedule', $issue) }}" data-confirm="{{ trans_choice('newsletters.admin.send_confirm', $subscribers, ['count' => $subscribers]) }}" data-confirm-button="{{ __('newsletters.admin.send') }}">
                                @csrf
                                <label class="form-check"><input type="radio" class="form-check-input" name="when" value="now" checked><span class="form-check-label">{{ __('newsletters.admin.now') }}</span></label>
                                <label class="form-check"><input type="radio" class="form-check-input" name="when" value="later"><span class="form-check-label">{{ __('newsletters.admin.later') }}</span></label>
                                <x-form.field name="scheduled_at" type="datetime-local" :label="__('newsletters.admin.at')" />
                                <button type="submit" class="btn btn-primary w-100">{{ __('newsletters.admin.send') }}</button>
                            </form>
                        @elseif ($issue->status === 'scheduled')
                            <form method="POST" action="{{ route('admin.newsletters.issues.unschedule', $issue) }}">@csrf<button type="submit" class="btn w-100">{{ __('newsletters.admin.unschedule') }}</button></form>
                        @endif
                    </div>
                </section>
                @if ($issue->status === 'draft')
                    <form method="POST" action="{{ route('admin.newsletters.issues.destroy', $issue) }}" data-confirm="{{ __('newsletters.admin.delete_issue_confirm') }}" data-confirm-button="{{ __('newsletters.admin.delete_issue') }}">@csrf @method('DELETE')<button type="submit" class="btn btn-ghost-danger">{{ __('newsletters.admin.delete_issue') }}</button></form>
                @endif
            @endif
        </div>
    </div>
</x-layouts.admin>
