</td></tr>
<tr><td style="padding:18px 28px;border-top:1px solid #DCDEE2;font:400 12px/1.5 Arial,Helvetica,sans-serif;color:#5B6470">
@isset($footer){{ $footer }}<br>@endisset
{{ $newsroom->legalName ?? $newsroom->name }}@if ($newsroom->address) · {{ $newsroom->address }}@endif
@isset($unsubscribe)<br><a href="{{ $unsubscribe }}" style="color:#5B6470">{{ __('newsletters.mail.unsubscribe') }}</a>@endisset
</td></tr>
</table>
</td></tr></table>
</body>
</html>
