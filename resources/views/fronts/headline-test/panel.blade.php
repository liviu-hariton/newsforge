{{-- A headline test (Fronts): two headlines shown at random on the fronts, views and clicks for each, then the editor keeps one. --}}
<section class="nf-panel__group" aria-labelledby="headline-test-title">
    <h3 class="h5" id="headline-test-title">{{ __('fronts.headline_test.title') }}</h3>
    @if ($running)
        <table class="table table-sm small mb-2 nf-headline-test">
            <thead><tr><th scope="col">{{ __('fronts.headline_test.headline') }}</th><th scope="col" class="text-end">{{ __('fronts.headline_test.views') }}</th><th scope="col" class="text-end">{{ __('fronts.headline_test.clicks') }}</th></tr></thead>
            <tbody>
                @foreach (['a', 'b'] as $variant)
                    <tr>
                        <th scope="row" class="fw-normal"><span class="badge bg-secondary-lt me-1">{{ strtoupper($variant) }}</span>{{ $running->{'headline_'.$variant} }}</th>
                        <td class="text-end nf-num">{{ number_format($running->{'views_'.$variant}, 0, ',', '.') }}</td>
                        <td class="text-end nf-num">{{ number_format($running->{'clicks_'.$variant}, 0, ',', '.') }}@if (($rate = $running->rate($variant)) !== null)<span class="text-secondary"> · {{ number_format($rate * 100, 1, ',', '.') }}%</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="small mb-2" role="status">
            @if ($confidence === null)
                {{ __('fronts.headline_test.too_few', ['views' => \App\Modules\Fronts\Support\HeadlineStats::MIN_VIEWS]) }}
            @elseif ($confidence >= 0.95)
                {{ __('fronts.headline_test.leader', ['variant' => ($running->rate('b') ?? 0) > ($running->rate('a') ?? 0) ? 'B' : 'A', 'confidence' => number_format($confidence * 100, 0)]) }}
            @else
                {{ __('fronts.headline_test.no_difference', ['confidence' => number_format($confidence * 100, 0)]) }}
            @endif
        </p>
        <div class="d-flex gap-2">
            <button type="submit" form="headline-test-keep-a" class="btn btn-sm flex-fill">{{ __('fronts.headline_test.keep_a') }}</button>
            <button type="submit" form="headline-test-keep-b" class="btn btn-sm flex-fill">{{ __('fronts.headline_test.keep_b') }}</button>
        </div>
    @else
        <p class="small text-secondary">{{ __('fronts.headline_test.help') }}</p>
        <x-form.field name="headline_b" id="f-headline-b" bag="headlineTest" form="headline-test-start" :label="__('fronts.headline_test.headline_b')" maxlength="300" />
        <button type="submit" form="headline-test-start" class="btn btn-sm w-100">{{ __('fronts.headline_test.start') }}</button>
        @if ($last)
            <p class="small text-secondary mt-2 mb-0">{{ __('fronts.headline_test.last', ['kept' => strtoupper((string) $last->kept), 'headline' => $last->kept === 'b' ? $last->headline_b : $last->headline_a, 'a' => number_format(($last->rate('a') ?? 0) * 100, 1, ',', '.'), 'b' => number_format(($last->rate('b') ?? 0) * 100, 1, ',', '.')]) }}</p>
        @endif
    @endif
</section>
