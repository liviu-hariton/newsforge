@php($current = request()->routeIs($item->active))
<li @class(['nav-item', 'active' => $current])>
    <a class="nav-link" href="{{ route($item->route) }}" @if ($current) aria-current="page" @endif>
        <span class="nav-link-icon"><x-icon :name="$item->icon" :size="20" /></span>
        <span class="nav-link-title">{{ __($item->label) }}</span>
    </a>
</li>
