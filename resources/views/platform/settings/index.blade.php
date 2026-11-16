<x-layouts.admin :title="__('platform.settings.title')">
    <div class="row row-cards">
        @foreach ($sections as $section)
            <div class="col-sm-6 col-lg-4">
                <a href="{{ route($section->route) }}" class="card card-link text-reset text-decoration-none h-100">
                    <div class="card-body d-flex gap-3">
                        <span class="avatar bg-primary-subtle text-primary-emphasis" aria-hidden="true"><x-icon :name="$section->icon" :size="20" /></span>
                        <span>
                            <span class="d-block fw-semibold">{{ __($section->label) }}</span>
                            <span class="d-block text-secondary">{{ __($section->description) }}</span>
                        </span>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</x-layouts.admin>
