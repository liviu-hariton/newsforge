@php($tz = config('app.timezone'))
<x-layouts.admin :title="__('submissions.admin.title')">
    <x-slot:subtitle>{{ __('submissions.admin.intro') }}</x-slot:subtitle>
    <x-flash />
    <div class="row g-3">
        <div class="col-12 col-xl-8">
                <nav class="nav nav-segmented mb-3" aria-label="{{ __('submissions.admin.filter') }}">
                    @foreach ([...\App\Modules\Submissions\Models\Submission::STATUSES, 'all'] as $option)
                        <a href="{{ route('admin.submissions.index', ['status' => $option]) }}" @class(['nav-link', 'active' => $status === $option]) @if ($status === $option) aria-current="page" @endif>{{ __('submissions.statuses.'.$option) }}</a>
                    @endforeach
                </nav>
                @if ($submissions->isEmpty())
                    <div class="card"><div class="card-body"><x-empty-state icon="camera" :filtered="$status !== 'new'">{{ __('submissions.admin.none') }}</x-empty-state></div></div>
                @else
                    <div class="row row-cards">
                        @foreach ($submissions as $submission)
                            @php($cover = $submission->files->first(fn ($f) => $f->isImage()))
                            <div class="col-sm-6 col-lg-4">
                                <a href="{{ route('admin.submissions.show', $submission) }}" class="card card-link h-100">
                                    @if ($cover)
                                        <img src="{{ route('admin.submissions.file', [$submission, $cover]) }}" alt="" class="card-img-top nf-submission-thumb" loading="lazy">
                                    @else
                                        <span class="card-img-top nf-submission-thumb d-flex align-items-center justify-content-center text-secondary" aria-hidden="true"><x-icon name="movie" :size="32" /></span>
                                    @endif
                                    <div class="card-body">
                                        <h2 class="card-title h4 mb-1">{{ $submission->title }}</h2>
                                        <p class="text-secondary small mb-0 nf-num">{{ $submission->created_at->timezone($tz)->translatedFormat('j M, H:i') }} · {{ trans_choice('submissions.account.files', $submission->files->count(), ['count' => $submission->files->count()]) }}</p>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                    @if ($submissions->hasPages())<div class="mt-3">{{ $submissions->links() }}</div>@endif
                @endif
        </div>
        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="submissions-settings">
                <div class="card-header"><h2 class="card-title" id="submissions-settings">{{ __('submissions.admin.settings') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.submissions.settings') }}">
                        @csrf
                        @method('PUT')
                        <x-form.switch name="enabled" :label="__('submissions.admin.enabled')" :checked="$settings->enabled" :help="__('submissions.admin.enabled_help', ['url' => $formUrl])" />
                        <button type="submit" class="btn btn-primary">{{ __('submissions.admin.save') }}</button>
                    </form>
                    <p class="small text-secondary mt-3 mb-0">{{ __('submissions.admin.privacy', ['days' => \App\Modules\Submissions\Console\PruneSubmissionsCommand::DAYS]) }}</p>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
