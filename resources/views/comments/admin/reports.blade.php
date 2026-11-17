@php $tz = config('app.timezone'); @endphp
<x-layouts.admin :title="__('comments.admin.reports')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('comments.admin.title') => route('admin.comments.index'), __('comments.admin.reports')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('comments.admin.reports_intro') }}</x-slot:subtitle>
    <x-slot:actions>
        <a href="{{ route('admin.comments.reports', ['status' => $status === 'open' ? 'decided' : 'open']) }}" class="btn">{{ $status === 'open' ? __('comments.admin.decided') : __('comments.admin.open_reports', ['count' => $open]) }}</a>
    </x-slot:actions>
    <x-flash />
    <div class="d-grid gap-3">
        @forelse ($reports as $report)
            @php($story = $report->comment ? ($stories[$report->comment->article_id] ?? null) : null)
            <article class="card">
                <div class="card-body">
                    <div class="small text-secondary mb-2">#{{ $report->id }} · {{ $report->created_at->timezone($tz)->translatedFormat('j M, H:i') }} · <strong class="text-body">{{ __('comments.categories.'.$report->category) }}</strong>@if ($report->claims_illegal) · <span class="text-danger">{{ __('comments.admin.claims_illegal') }}</span>@endif</div>
                    <p class="mb-2"><em>{{ $report->explanation }}</em></p>
                    @if ($report->comment)
                        <blockquote class="border-start ps-3 mb-3"><p class="mb-1" style="white-space: pre-line">{{ $report->comment->body }}</p><footer class="small text-secondary">{{ $report->comment->author_name }} · {{ __('comments.statuses.'.$report->comment->status) }}@if ($story) · <a href="{{ $story->url }}#comment-{{ $report->comment->id }}">{{ $story->headline }}</a>@endif</footer></blockquote>
                    @endif
                    @if ($report->status === 'open')
                        <form method="POST" action="{{ route('admin.comments.reports.decide', $report) }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-md-3"><label class="form-label" for="decision-{{ $report->id }}">{{ __('comments.admin.decision') }}</label><select id="decision-{{ $report->id }}" name="decision" class="form-select"><option value="remove">{{ __('comments.admin.remove') }}</option><option value="keep">{{ __('comments.admin.keep') }}</option></select></div>
                            <div class="col-md-3"><label class="form-label" for="rground-{{ $report->id }}">{{ __('comments.admin.ground') }}</label><select id="rground-{{ $report->id }}" name="ground" class="form-select"><option value="terms">{{ __('comments.grounds.terms') }}</option><option value="illegal" @selected($report->claims_illegal)>{{ __('comments.grounds.illegal') }}</option></select></div>
                            <div class="col-md-3"><label class="form-label" for="rcategory-{{ $report->id }}">{{ __('comments.admin.category') }}</label><select id="rcategory-{{ $report->id }}" name="category" class="form-select">@foreach ($categories as $category)<option value="{{ $category }}" @selected($report->category === $category)>{{ __('comments.categories.'.$category) }}</option>@endforeach</select></div>
                            <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">{{ __('comments.admin.decide') }}</button></div>
                            <div class="col-12"><label class="visually-hidden" for="note-{{ $report->id }}">{{ __('comments.admin.explanation') }}</label><textarea id="note-{{ $report->id }}" name="note" rows="2" class="form-control" placeholder="{{ __('comments.admin.note_help') }}"></textarea></div>
                        </form>
                    @else
                        <p class="small mb-0">{{ __('comments.admin.report_statuses.'.$report->status) }} · {{ $report->decided_at?->timezone($tz)->translatedFormat('j M, H:i') }}@if ($report->decision_note) · {{ $report->decision_note }}@endif</p>
                    @endif
                </div>
            </article>
        @empty
            <p class="text-secondary">{{ __('comments.admin.no_reports') }}</p>
        @endforelse
    </div>
    <div class="mt-3">{{ $reports->links() }}</div>
</x-layouts.admin>
