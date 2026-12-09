@php $tz = config('app.timezone'); @endphp
<x-layouts.admin :title="__('listings.admin.reports')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('listings.admin.title') => route('admin.listings.index'), __('listings.admin.reports')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('listings.admin.reports_intro') }}</x-slot:subtitle>
    <x-slot:actions>
        <a href="{{ route('admin.listings.reports', ['status' => $status === 'open' ? 'decided' : 'open']) }}" class="btn">{{ $status === 'open' ? __('listings.admin.decided') : __('listings.admin.open_reports', ['count' => $open]) }}</a>
    </x-slot:actions>
    <x-flash />
    <div class="d-grid gap-3">
        @forelse ($reports as $report)
            <article class="card">
                <div class="card-body">
                    <div class="small text-secondary mb-2">#{{ $report->id }} · {{ $report->created_at->timezone($tz)->translatedFormat('j M, H:i') }} · <strong class="text-body">{{ __('listings.categories.'.$report->category) }}</strong>@if ($report->claims_illegal) · <span class="text-danger">{{ __('listings.admin.claims_illegal') }}</span>@endif</div>
                    <p class="mb-2"><em>{{ $report->explanation }}</em></p>
                    @if ($report->listing)
                        <blockquote class="border-start ps-3 mb-3">
                            <p class="mb-1"><a href="{{ route('admin.listings.edit', $report->listing) }}"><strong>{{ $report->listing->title }}</strong></a></p>
                            <p class="mb-1">{{ \Illuminate\Support\Str::limit($report->listing->body, 400) }}</p>
                            <footer class="small text-secondary">L-{{ $report->listing->id }} · {{ __('listings.types.'.$report->listing->type) }} · {{ __('listings.statuses.'.$report->listing->status) }}</footer>
                        </blockquote>
                    @else
                        <p class="small text-secondary">{{ __('listings.admin.listing_gone') }}</p>
                    @endif
                    @if ($report->status === 'open')
                        <form method="POST" action="{{ route('admin.listings.reports.decide', $report) }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-md-3"><label class="form-label" for="decision-{{ $report->id }}">{{ __('listings.admin.decision') }}</label><select id="decision-{{ $report->id }}" name="decision" class="form-select"><option value="remove">{{ __('listings.admin.remove') }}</option><option value="keep">{{ __('listings.admin.keep') }}</option></select></div>
                            <div class="col-md-3"><label class="form-label" for="rground-{{ $report->id }}">{{ __('listings.admin.ground') }}</label><select id="rground-{{ $report->id }}" name="ground" class="form-select"><option value="terms">{{ __('listings.grounds.terms') }}</option><option value="illegal" @selected($report->claims_illegal)>{{ __('listings.grounds.illegal') }}</option></select></div>
                            <div class="col-md-3"><label class="form-label" for="rcategory-{{ $report->id }}">{{ __('listings.admin.reason') }}</label><select id="rcategory-{{ $report->id }}" name="category" class="form-select">@foreach ($categories as $category)<option value="{{ $category }}" @selected($report->category === $category)>{{ __('listings.categories.'.$category) }}</option>@endforeach</select></div>
                            <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">{{ __('listings.admin.decide') }}</button></div>
                            <div class="col-12"><label class="visually-hidden" for="note-{{ $report->id }}">{{ __('listings.admin.explanation') }}</label><textarea id="note-{{ $report->id }}" name="note" rows="2" class="form-control" placeholder="{{ __('listings.admin.note_help') }}"></textarea></div>
                        </form>
                    @else
                        <p class="small mb-0">{{ __('listings.admin.report_statuses.'.$report->status) }} · {{ $report->decided_at?->timezone($tz)->translatedFormat('j M, H:i') }}@if ($report->decision_note) · {{ $report->decision_note }}@endif</p>
                    @endif
                </div>
            </article>
        @empty
            <div class="card"><x-empty-state icon="flag" :heading="__('listings.admin.no_reports')">{{ __('listings.admin.no_reports_help') }}</x-empty-state></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $reports->links() }}</div>
</x-layouts.admin>
