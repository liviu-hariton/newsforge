@include('newsletters.mail.layout-top')
<p style="margin:0 0 16px;font:400 16px/1.55 Georgia,'Times New Roman',serif;color:#15191F">{{ __('newsletters.mail.confirm_text', ['newsroom' => $newsroom->name]) }}</p>
<ul style="margin:0 0 20px;padding-left:20px;font:600 16px/1.5 Arial,Helvetica,sans-serif;color:#15191F">@foreach ($lists as $name)<li>{{ $name }}</li>@endforeach</ul>
<p style="margin:0 0 24px"><a href="{{ $url }}" style="display:inline-block;padding:12px 20px;background:#0D6B65;color:#FFFFFF;text-decoration:none;border-radius:2px;font:600 16px Arial,Helvetica,sans-serif">{{ __('newsletters.mail.confirm_action') }}</a></p>
<p style="margin:0;font:400 14px/1.5 Arial,Helvetica,sans-serif;color:#454D59">{{ __('newsletters.mail.confirm_ignore') }}</p>
@include('newsletters.mail.layout-bottom')
