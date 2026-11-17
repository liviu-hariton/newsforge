<x-layouts.admin :title="__('membership.admin.prompts')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('membership.admin.members') => route('admin.membership.members.index'), __('membership.admin.prompts')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('membership.admin.prompts_intro') }}</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('admin.membership.prompts.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('membership.admin.new_prompt') }}</a></x-slot:actions>
    <x-flash />
    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>{{ __('membership.admin.name') }}</th><th>{{ __('membership.admin.prompt_kind') }}</th><th class="text-end">{{ __('membership.admin.impressions') }}</th><th class="text-end">{{ __('membership.admin.clicks') }}</th><th class="text-end">{{ __('membership.admin.conversions') }}</th></tr></thead>
                <tbody>
                    @forelse ($prompts as $prompt)
                        @php($converted = ($joined[$prompt->id] ?? 0) + ($gave[$prompt->id] ?? 0))
                        <tr>
                            <td><a href="{{ route('admin.membership.prompts.edit', $prompt) }}" class="fw-medium">{{ $prompt->name }}</a>@unless ($prompt->is_active) <span class="badge bg-secondary-lt ms-1">{{ __('membership.admin.prompt_off') }}</span>@endunless <span class="small text-secondary">{{ strtoupper($prompt->locale) }}</span></td>
                            <td>{{ __('membership.admin.prompt_kinds.'.$prompt->kind) }}</td>
                            <td class="text-end nf-num">{{ number_format($prompt->impressions, 0, ',', '.') }}</td>
                            <td class="text-end nf-num">{{ number_format($prompt->clicks, 0, ',', '.') }}@if ($prompt->impressions > 0) <span class="text-secondary">· {{ number_format($prompt->clicks / $prompt->impressions * 100, 1, ',', '.') }}%</span>@endif</td>
                            <td class="text-end nf-num">{{ $converted }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">{{ __('membership.admin.no_prompts') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
