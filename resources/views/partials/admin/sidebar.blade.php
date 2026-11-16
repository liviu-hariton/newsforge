@inject('menu', 'App\Modules\Platform\Contracts\AdminMenu')
@php
    $items = array_values(array_filter($menu->items(), static fn ($item) => Route::has($item->route)
        && ($item->permissions === [] || (auth()->user()?->canAny($item->permissions) ?? false))));
    $home = $items === [] ? url('/') : route($items[0]->route);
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
                    @foreach ($items as $item)
                        @php($current = request()->routeIs($item->active))
                        <li @class(['nav-item', 'active' => $current])>
                            <a class="nav-link" href="{{ route($item->route) }}" @if ($current) aria-current="page" @endif>
                                <span class="nav-link-icon"><x-icon :name="$item->icon" :size="20" /></span>
                                <span class="nav-link-title">{{ __($item->label) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="mt-auto w-100 border-top px-3 py-3 d-none d-lg-flex justify-content-between small">
                <a href="https://newsforge.eu/docs">{{ __('platform.admin.docs') }}</a>
                <span>{{ __('platform.admin.licence') }}</span>
            </div>
        </div>
    </div>
</aside>
