{{-- Categories, tags and topics share one menu entry. --}}
<nav class="nav nav-underline mb-4 flex-nowrap overflow-x-auto" aria-label="{{ __('taxonomy.menu') }}">
    @foreach (['categories', 'tags', 'topics'] as $section)
        @php($current = request()->routeIs('admin.taxonomy.'.$section.'.*'))
        <a href="{{ route('admin.taxonomy.'.$section.'.index') }}" @class(['nav-link text-nowrap', 'active' => $current]) @if ($current) aria-current="page" @endif>{{ __('taxonomy.sections.'.$section) }}</a>
    @endforeach
</nav>
