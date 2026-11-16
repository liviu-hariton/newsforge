@props(['report', 'title', 'passed', 'failed', 'id' => 'check-report'])
{{-- The step-by-step result of a connection test (App\Modules\Platform\Data\CheckReport). --}}
<section {{ $attributes->class(['card', 'border-danger' => ! $report->passed()]) }} aria-labelledby="{{ $id }}">
    <div class="card-header">
        <div>
            <h2 class="card-title" id="{{ $id }}">{{ $title }}</h2>
            <p class="card-subtitle mb-0 {{ $report->passed() ? 'text-success' : 'text-danger' }}">{{ $report->passed() ? $passed : $failed }}</p>
        </div>
    </div>
    <ul class="list-group list-group-flush">
        @foreach ($report->steps as $step)
            <li class="list-group-item d-flex gap-2">
                @php($icon = ['passed' => ['circle-check', 'text-success'], 'warning' => ['alert-triangle', 'text-warning'], 'failed' => ['circle-x', 'text-danger']][$step->result] ?? ['info-circle', 'text-secondary'])
                <x-icon :name="$icon[0]" :size="20" class="{{ $icon[1] }} flex-shrink-0 mt-1" />
                <div class="min-w-0">
                    <div>{{ $report->label($step) }}<span class="visually-hidden">: {{ __('platform.check.results.'.$step->result) }}</span></div>
                    @if ($step->detail)<div class="small text-secondary text-break">{{ $step->detail }}</div>@endif
                </div>
            </li>
        @endforeach
    </ul>
</section>
