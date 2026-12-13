{{-- Dashboard: today's most read stories, with their page views so far. --}}
<ol class="nf-dash-list nf-dash-list--ranked">
    @foreach ($stories as $story)
        <li>
            <span class="nf-dash-list__rank">{{ $loop->iteration }}</span>
            <a href="{{ $story->url }}" class="nf-dash-list__title" lang="{{ $story->locale }}" target="_blank" rel="noopener">{{ $story->headline }}</a>
            <span class="nf-dash-list__figure">{{ number_format($views[$story->id] ?? 0) }}</span>
        </li>
    @endforeach
</ol>
