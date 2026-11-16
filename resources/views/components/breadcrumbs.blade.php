@props(['items' => []])
{{--
    label => url for the links, then a plain value for the current page:
    <x-breadcrumbs :items="[__('orders.title') => route('admin.orders.index'), $order->number]" />
--}}
<nav aria-label="{{ __('platform.admin.breadcrumb') }}" class="mb-1">
    <ol class="breadcrumb">
        @foreach ($items as $label => $url)
            @if (is_int($label))
                <li class="breadcrumb-item active" aria-current="page">{{ $url }}</li>
            @else
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @endif
        @endforeach
    </ol>
</nav>
