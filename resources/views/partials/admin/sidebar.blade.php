@inject('menu', 'App\Modules\Platform\Contracts\AdminMenu')
@php
    $items = array_values(array_filter($menu->items(), static fn ($item) => Route::has($item->route)
        && ($item->permissions === [] || (auth()->user()?->canAny($item->permissions) ?? false))));
    $home = $items === [] ? url('/') : route($items[0]->route);
    $groups = collect($items)->groupBy(static fn ($item) => $item->group->value);
    // A short menu is shown whole; a long one opens at the newsroom's daily work and the current page.
    $short = count($items) <= 12;
@endphp
{{-- The frame (mockups/AdminKit): a quiet surface beside the page; it collapses to a top bar below lg. --}}
<aside class="navbar navbar-vertical navbar-expand-lg nf-frame">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu"
                aria-controls="sidebar-menu" aria-expanded="false" aria-label="{{ __('platform.admin.open_menu') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <a href="{{ $home }}" class="navbar-brand py-lg-3">
            <x-wordmark :size="28" />
        </a>

        <div class="collapse navbar-collapse" id="sidebar-menu">
            <nav class="w-100" aria-label="{{ __('platform.admin.main_menu') }}">
                <ul class="navbar-nav pt-lg-2">
                    @foreach ($groups as $entries)
                        @php($group = $entries->first()->group)
                        @if ($group->label() === null)
                            @each('partials.admin.sidebar-item', $entries, 'item')
                        @else
                            @php($here = $entries->contains(static fn ($item) => request()->routeIs($item->active)))
                            <li class="nf-menu-group">
                                <details data-nf-menu-group="{{ $group->value }}" @if ($here) data-nf-here @endif @if ($here || $short || $group === App\Modules\Platform\Data\MenuGroup::Newsroom) open @endif>
                                    <summary>
                                        <span>{{ $group->label() }}</span>
                                        <x-icon name="chevron-down" :size="16" />
                                    </summary>
                                    <ul class="list-unstyled">
                                        @each('partials.admin.sidebar-item', $entries, 'item')
                                    </ul>
                                </details>
                            </li>
                        @endif
                    @endforeach
                </ul>
                @include('partials.admin.sidebar-script')
            </nav>

            <div class="mt-auto w-100 border-top px-3 py-3 d-none d-lg-flex justify-content-between small">
                <a href="https://newsforge.eu/docs">{{ __('platform.admin.docs') }}</a>
                <span>{{ __('platform.admin.licence') }}</span>
            </div>
        </div>
    </div>
</aside>
