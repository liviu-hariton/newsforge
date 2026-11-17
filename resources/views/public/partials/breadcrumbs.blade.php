{{-- Breadcrumbs from the category trail; the BreadcrumbList markup comes from the structured data builder. --}}
@if ($trail !== [])
    <nav class="nf-breadcrumbs" aria-label="{{ __('content.public.breadcrumb') }}">
        <ol>
            @foreach ($trail as $term)
                <li>@if ($term->url && ! (($current ?? false) && $loop->last))<a href="{{ $term->url }}">{{ $term->name }}</a>@else<span aria-current="page">{{ $term->name }}</span>@endif</li>
            @endforeach
        </ol>
    </nav>
@endif
