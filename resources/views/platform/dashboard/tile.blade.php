{{-- One figure: label, value, a line about it, and its recent history as bars (the current one in colour). --}}
<section class="card nf-tile h-100" aria-labelledby="{{ $id }}">
    <div class="card-body">
        <h2 class="nf-tile__label" id="{{ $id }}">
            @if ($tile->url)<a href="{{ $tile->url }}" class="stretched-link">{{ $tile->label }}</a>@else{{ $tile->label }}@endif
        </h2>
        <p class="nf-tile__value">{{ $tile->value }}</p>
        @if ($tile->detail)
            <p @class(['nf-tile__detail', 'text-secondary' => $tile->tone === 'neutral', 'text-success' => $tile->tone === 'success', 'text-warning' => $tile->tone === 'warning', 'text-danger' => $tile->tone === 'danger'])>{{ $tile->detail }}</p>
        @endif
        @if ($tile->series !== [])
            <div @class(['nf-tile__bars', 'is-danger' => $tile->tone === 'danger']) aria-hidden="true">
                @foreach ($tile->bars() as $height)
                    <span style="height: {{ $height }}%"></span>
                @endforeach
            </div>
            @if ($tile->seriesLabel)
                <p class="visually-hidden">{{ $tile->seriesLabel }}: {{ implode(', ', $tile->series) }}</p>
            @endif
        @endif
    </div>
</section>
