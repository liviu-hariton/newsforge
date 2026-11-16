{{--
    The admin header. Global search, the store switcher and the chat button
    (DESIGN.md §8) join it when their modules land; nothing here is a placeholder.
--}}
<header class="navbar navbar-expand d-print-none">
    <div class="container-xl">
        <div class="navbar-nav flex-row ms-auto align-items-center gap-2">
            <div class="nav-item dropdown">
                <button type="button" class="btn btn-icon" data-bs-toggle="dropdown" aria-expanded="false"
                        aria-label="{{ __('platform.admin.theme') }}" data-bs-placement="bottom">
                    <x-icon name="sun" class="hide-theme-dark" />
                    <x-icon name="moon" class="hide-theme-light" />
                </button>
                <div class="dropdown-menu dropdown-menu-end" role="menu" aria-label="{{ __('platform.admin.theme') }}">
                    @foreach (['light' => 'sun', 'dark' => 'moon', 'auto' => 'device-desktop'] as $theme => $icon)
                        <button type="button" class="dropdown-item" role="menuitemradio" aria-checked="false" data-nf-theme="{{ $theme }}">
                            <x-icon :name="$icon" :size="16" class="me-2" />{{ __('platform.admin.theme_'.$theme) }}
                        </button>
                    @endforeach
                </div>
            </div>

            @auth
                <div class="nav-item dropdown">
                    <button type="button" class="nav-link d-flex lh-1 p-0 px-2 border-0 bg-transparent" data-bs-toggle="dropdown"
                            aria-expanded="false" aria-label="{{ __('platform.admin.account') }}">
                        <span class="avatar avatar-sm rounded-circle bg-primary-subtle text-primary-emphasis" aria-hidden="true">
                            {{ Str::of(auth()->user()->name)->explode(' ')->map(fn ($part) => Str::substr($part, 0, 1))->take(2)->implode('') }}
                        </span>
                        <span class="d-none d-xl-block ps-2 text-start">
                            <span class="d-block fw-semibold">{{ auth()->user()->name }}</span>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <a class="dropdown-item" href="{{ route('admin.security') }}"><x-icon name="user-circle" :size="16" class="me-2" />{{ __('platform.admin.account') }}</a>
                        @if (Route::has('logout'))
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item"><x-icon name="logout" :size="16" class="me-2" />{{ __('platform.admin.logout') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endauth
        </div>
    </div>
</header>
