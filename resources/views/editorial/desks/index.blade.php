<x-layouts.admin :title="__('editorial.desks.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('editorial.desks.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('editorial.desks.intro') }}</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('admin.editorial.desks.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('editorial.desks.new') }}</a></x-slot:actions>
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>{{ __('editorial.desks.name') }}</th><th>{{ __('editorial.desks.workflow') }}</th><th class="text-end">{{ __('editorial.desks.members') }}</th><th class="text-end">{{ __('editorial.desks.checks') }}</th><th class="text-end">{{ __('editorial.desks.stories') }}</th></tr></thead>
                        <tbody>
                            @foreach ($desks as $desk)
                                <tr>
                                    <td><a href="{{ route('admin.editorial.desks.edit', $desk) }}" class="fw-medium">{{ $desk->label() }}</a>@unless ($desk->is_active) <span class="badge bg-secondary-lt ms-1">{{ __('editorial.desks.inactive') }}</span>@endunless</td>
                                    <td>{{ $desk->workflow?->getTranslation('name', app()->getLocale(), true) }}</td>
                                    <td class="text-end nf-num">{{ $desk->members_count }}</td>
                                    <td class="text-end nf-num">{{ $desk->checks->count() }}</td>
                                    <td class="text-end nf-num">{{ $counts[$desk->id] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="workflows-title">
                <div class="card-header"><h2 class="card-title" id="workflows-title">{{ __('editorial.workflows.title') }}</h2></div>
                <ul class="list-group list-group-flush">
                    @foreach ($workflows as $workflow)
                        <li class="list-group-item d-flex justify-content-between"><a href="{{ route('admin.editorial.workflows.edit', $workflow) }}">{{ $workflow->getTranslation('name', app()->getLocale(), true) }}</a><span class="text-secondary nf-num">{{ trans_choice('editorial.workflows.stage_count', $workflow->stages_count, ['count' => $workflow->stages_count]) }}</span></li>
                    @endforeach
                </ul>
                <div class="card-body small text-secondary">{{ __('editorial.workflows.help') }}</div>
            </section>
        </div>
    </div>
</x-layouts.admin>
