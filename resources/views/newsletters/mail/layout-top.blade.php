{{-- Reader e-mail: tables and inline styles, as mail programs need; the design system's colours. --}}
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="color-scheme" content="light"><title>{{ $subject }}</title></head>
<body style="margin:0;padding:0;background:#F2F1EE">
@isset($preheader)<div style="display:none;max-height:0;overflow:hidden;opacity:0">{{ $preheader }}</div>@endisset
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F2F1EE"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FAF9F7;border:1px solid #DCDEE2">
<tr><td style="padding:20px 28px;border-bottom:2px solid #15191F;font:700 24px/1.2 Georgia,'Times New Roman',serif;color:#15191F">{{ $newsroom->name }}</td></tr>
<tr><td style="padding:24px 28px">
