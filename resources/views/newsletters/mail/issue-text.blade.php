{{ $issue->subject }}

@if ($issue->intro)
{{ $issue->intro }}

@endif
@foreach ($stories as $story)
{{ $story->isPremium ? '['.__('content.public.premium_label').'] ' : '' }}{{ $story->headline }}
@if ($story->standfirst)
{{ $story->standfirst }}
@endif
{{ $story->url }}

@endforeach
--
{{ $footer }}
{{ $newsroom->legalName ?? $newsroom->name }}
@if ($unsubscribe)
{{ __('newsletters.mail.unsubscribe') }}: {{ $unsubscribe }}
@endif
