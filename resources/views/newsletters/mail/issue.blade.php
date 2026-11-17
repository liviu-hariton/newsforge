@include('newsletters.mail.layout-top')
@if ($issue->intro)
    @foreach (preg_split("/\n\s*\n/", $issue->intro) as $paragraph)
        <p style="margin:0 0 16px;font:400 17px/1.6 Georgia,'Times New Roman',serif;color:#15191F">{!! nl2br(e(trim($paragraph))) !!}</p>
    @endforeach
@endif
@foreach ($stories as $story)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #DCDEE2"><tr><td style="padding:16px 0">
        @if ($story->isPremium)<div style="margin:0 0 6px;font:700 11px/1.2 Arial,Helvetica,sans-serif;letter-spacing:.06em;text-transform:uppercase;color:#7F5C00">{{ __('content.public.premium_label') }}</div>@endif
        <a href="{{ $story->url }}" style="font:600 20px/1.3 Arial,Helvetica,sans-serif;color:#15191F;text-decoration:none">{{ $story->headline }}</a>
        @if ($story->standfirst)<p style="margin:8px 0 0;font:400 16px/1.5 Georgia,'Times New Roman',serif;color:#454D59">{{ $story->standfirst }}</p>@endif
        <p style="margin:8px 0 0;font:400 13px/1.4 Arial,Helvetica,sans-serif;color:#5B6470">@if ($story->authors !== []){{ collect($story->authors)->pluck('name')->join(', ') }} · @endif<a href="{{ $story->url }}" style="color:#0D6B65">{{ __('newsletters.mail.read') }}</a></p>
    </td></tr></table>
@endforeach
@include('newsletters.mail.layout-bottom')
