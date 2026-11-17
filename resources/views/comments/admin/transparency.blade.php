<x-layouts.admin :title="__('comments.admin.transparency_title', ['year' => $year])">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('comments.admin.title') => route('admin.comments.index'), __('comments.admin.transparency')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('comments.admin.transparency_intro') }}</x-slot:subtitle>
    <x-slot:actions>
        <form method="GET" class="d-flex gap-2">
            <label class="visually-hidden" for="t-year">{{ __('comments.admin.year') }}</label>
            <select id="t-year" name="year" class="form-select">@foreach (range((int) now()->format('Y'), 2024) as $y)<option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>@endforeach</select>
            <button type="submit" class="btn">{{ __('comments.admin.show') }}</button>
        </form>
        <a href="{{ route('admin.comments.transparency', ['year' => $year, 'format' => 'csv']) }}" class="btn"><x-icon name="download" class="me-1" />CSV</a>
    </x-slot:actions>
    <div class="card">
        <div class="table-responsive">
            <table class="table card-table">
                <tbody>
                    @foreach ($report as $measure => $value)
                        <tr>
                            <th scope="row" style="width: 45%">{{ __('comments.transparency.'.$measure) }}</th>
                            <td class="nf-num">
                                @if (is_array($value))
                                    @forelse ($value as $key => $n){{ __('comments.transparency_keys.'.$key) !== 'comments.transparency_keys.'.$key ? __('comments.transparency_keys.'.$key) : $key }}: {{ $n }}@if (! $loop->last) · @endif @empty — @endforelse
                                @else
                                    {{ $value ?? '—' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
