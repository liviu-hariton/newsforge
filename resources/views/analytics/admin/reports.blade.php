@php
    use Illuminate\Support\Number;
    $n = static fn (int $value): string => (string) Number::format($value, locale: app()->getLocale());
    $max = max(1, ...array_map(static fn (array $d): int => $d['views'], $report['days']));
    $query = array_filter(['days' => $custom ? null : $days, 'from' => $custom ? $from->toDateString() : null, 'to' => $custom ? $to->toDateString() : null, 'edition' => $edition]);
    $csv = static fn (string $table): string => route('admin.analytics.index', [...$query, 'format' => 'csv', 'table' => $table]);
@endphp
<x-layouts.admin :title="__('analytics.title')">
    <x-slot:subtitle>{{ __('analytics.intro') }}</x-slot:subtitle>
    <form method="GET" class="card mb-3" role="search" aria-label="{{ __('analytics.period') }}">
        <div class="card-body d-flex flex-wrap gap-2 align-items-end">
            <div class="btn-group" role="group" aria-label="{{ __('analytics.period') }}">
                @foreach ([1, 7, 30, 90] as $option)
                    <a href="{{ route('admin.analytics.index', array_filter(['days' => $option, 'edition' => $edition])) }}" @class(['btn', 'btn-primary' => ! $custom && $days === $option]) @if (! $custom && $days === $option) aria-current="true" @endif>{{ __('analytics.periods.'.$option) }}</a>
                @endforeach
            </div>
            <div><label class="form-label" for="a-from">{{ __('analytics.from') }}</label><input id="a-from" type="date" name="from" class="form-control" value="{{ $from->toDateString() }}"></div>
            <div><label class="form-label" for="a-to">{{ __('analytics.to') }}</label><input id="a-to" type="date" name="to" class="form-control" value="{{ $to->toDateString() }}"></div>
            @if (count($editions) > 1)
                <div><label class="form-label" for="a-edition">{{ __('analytics.edition') }}</label><select id="a-edition" name="edition" class="form-select"><option value="">{{ __('analytics.all_editions') }}</option>@foreach ($editions as $code)<option value="{{ $code }}" @selected($edition === $code)>{{ strtoupper($code) }}</option>@endforeach</select></div>
            @endif
            <button type="submit" class="btn">{{ __('analytics.show') }}</button>
        </div>
    </form>

    <div class="row row-cards">
        <div class="col-12 col-xl-4">
            <section class="card">
                <div class="card-header"><h2 class="card-title">{{ __('analytics.by_day') }}</h2><div class="card-actions"><a href="{{ $csv('days') }}" class="btn btn-sm">CSV</a></div></div>
                <div class="card-body">
                    <p class="mb-3"><span class="h1 nf-num">{{ $n($report['total']) }}</span> <span class="text-secondary">{{ __('analytics.views_between', ['from' => $from->translatedFormat('j M'), 'to' => $to->translatedFormat('j M Y')]) }}</span></p>
                    <table class="table table-sm mb-0">
                        <caption class="visually-hidden">{{ __('analytics.by_day') }}</caption>
                        <thead><tr><th scope="col">{{ __('analytics.day') }}</th><th scope="col" class="text-end">{{ __('analytics.views') }}</th></tr></thead>
                        <tbody>
                            @foreach (array_reverse(array_slice($report['days'], -31)) as $day)
                                <tr>
                                    <td class="text-nowrap">{{ \Carbon\CarbonImmutable::parse($day['day'])->translatedFormat('D j M') }}</td>
                                    <td class="nf-num" style="width: 60%"><span class="nf-bar-row"><span class="nf-bar" aria-hidden="true"><span style="width: {{ round($day['views'] * 100 / $max) }}%"></span></span><span>{{ $n($day['views']) }}</span></span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-8">
            <section class="card mb-3">
                <div class="card-header"><h2 class="card-title">{{ __('analytics.stories') }}</h2><div class="card-actions"><a href="{{ $csv('stories') }}" class="btn btn-sm">CSV</a></div></div>
                @if ($report['stories'] === [])
                    <div class="card-body text-secondary">{{ __('analytics.empty') }}</div>
                @else
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter">
                            <thead><tr><th scope="col">{{ __('analytics.story') }}</th><th scope="col">{{ __('analytics.section') }}</th><th scope="col" class="text-end">{{ __('analytics.views') }}</th></tr></thead>
                            <tbody>
                                @foreach (array_slice($report['stories'], 0, 25) as $story)
                                    <tr>
                                        <td>@if ($story['url'])<a href="{{ $story['url'] }}">{{ $story['headline'] }}</a>@else{{ $story['headline'] }}@endif<div class="small text-secondary">{{ $story['authors'] }}</div></td>
                                        <td class="text-secondary">{{ $story['section'] }}</td>
                                        <td class="text-end nf-num">{{ $n($story['views']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
            <div class="row row-cards">
                @foreach (['sections' => 'by_section', 'authors' => 'by_author'] as $table => $heading)
                    <div class="col-12 col-md-6">
                        <section class="card">
                            <div class="card-header"><h2 class="card-title">{{ __('analytics.'.$heading) }}</h2><div class="card-actions"><a href="{{ $csv($table) }}" class="btn btn-sm">CSV</a></div></div>
                            <div class="table-responsive">
                                <table class="table card-table">
                                    <thead><tr><th scope="col">{{ __('analytics.name') }}</th><th scope="col" class="text-end">{{ __('analytics.stories_count') }}</th><th scope="col" class="text-end">{{ __('analytics.views') }}</th></tr></thead>
                                    <tbody>
                                        @forelse (array_slice($report[$table], 0, 15) as $row)
                                            <tr><td>{{ $row['name'] }}</td><td class="text-end nf-num">{{ $row['stories'] }}</td><td class="text-end nf-num">{{ $n($row['views']) }}</td></tr>
                                        @empty
                                            <tr><td colspan="3" class="text-secondary">{{ __('analytics.empty') }}</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            @if ($table === 'authors')<div class="card-footer small text-secondary">{{ __('analytics.shared') }}</div>@endif
                        </section>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.admin>
