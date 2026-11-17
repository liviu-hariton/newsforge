{{ __('newsletters.mail.confirm_text', ['newsroom' => $newsroom->name]) }}

@foreach ($lists as $name)
- {{ $name }}
@endforeach

{{ __('newsletters.mail.confirm_action') }}: {{ $url }}

{{ __('newsletters.mail.confirm_ignore') }}

{{ $newsroom->name }}
