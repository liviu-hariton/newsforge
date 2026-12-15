<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    <p><a class="nf-button nf-button--primary" href="{{ $form }}">{{ __('submissions.account.send') }}</a></p>
    @if ($submissions->isEmpty())
        <p class="nf-account__empty">{{ __('submissions.account.empty') }}</p>
    @else
        <ul class="nf-submissions">
            @foreach ($submissions as $submission)
                <li>
                    <p class="nf-submissions__meta">{{ $submission->created_at->timezone(config('app.timezone'))->translatedFormat('j F Y') }} · {{ trans_choice('submissions.account.files', $submission->files_count, ['count' => $submission->files_count]) }}</p>
                    <h2 class="nf-submissions__title">{{ $submission->title }}</h2>
                    <p class="nf-submissions__state"><strong>{{ __('submissions.account.statuses.'.$submission->status) }}</strong>@if ($submission->review_note) · {{ $submission->review_note }}@endif</p>
                </li>
            @endforeach
        </ul>
    @endif
</x-audience.account>
