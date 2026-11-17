@php
    $l = $invoice['language'] ?? 'en';
    $t = static fn (string $key, array $replace = []): string => (string) __('membership.invoice_pdf.'.$key, $replace, $l);
    $credit = ($invoice['kind'] ?? 'invoice') === 'credit';
    $date = \Carbon\CarbonImmutable::parse($invoice['issued_on'])->locale($l)->translatedFormat('j F Y');
@endphp
<!doctype html>
<html lang="{{ $l }}">
<head>
<meta charset="utf-8">
<title>{{ $credit ? $t('credit_title') : $t('title') }} {{ $invoice['series'] }} {{ $invoice['number'] }}</title>
<style>
    @page { margin: 22mm 18mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; line-height: 1.45; color: #15191F; }
    h1 { margin: 0 0 2pt; font-size: 17pt; font-weight: bold; }
    .muted { color: #5B6470; }
    .head { width: 100%; margin-bottom: 18pt; }
    .head td { vertical-align: top; }
    .parties { width: 100%; margin-bottom: 18pt; }
    .parties td { width: 50%; vertical-align: top; padding-right: 12pt; }
    .label { margin: 0 0 3pt; color: #5B6470; font-size: 7.5pt; font-weight: bold; letter-spacing: 0.06em; text-transform: uppercase; }
    .name { font-weight: bold; }
    table.lines { width: 100%; border-collapse: collapse; margin-bottom: 12pt; }
    table.lines th { padding: 5pt 4pt; border-bottom: 1.5pt solid #15191F; font-size: 8pt; text-align: left; }
    table.lines td { padding: 6pt 4pt; border-bottom: 0.5pt solid #DCDEE2; }
    .num { text-align: right; white-space: nowrap; }
    table.totals { width: 48%; margin-left: 52%; border-collapse: collapse; }
    table.totals td { padding: 3pt 4pt; }
    table.totals tr.grand td { padding-top: 6pt; border-top: 1.5pt solid #15191F; font-size: 11pt; font-weight: bold; }
    .notes { margin-top: 22pt; padding-top: 8pt; border-top: 0.5pt solid #DCDEE2; color: #454D59; font-size: 8.5pt; white-space: pre-line; }
    .stamp { display: inline-block; margin-top: 4pt; padding: 2pt 6pt; border: 1pt solid #0D6B65; color: #0D6B65; font-size: 8pt; font-weight: bold; letter-spacing: 0.06em; text-transform: uppercase; }
</style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                <h1>{{ $credit ? $t('credit_title') : $t('title') }}</h1>
                <div>{{ $t('number') }} <strong>{{ $invoice['series'] }} {{ $invoice['number'] }}</strong></div>
                <div class="muted">{{ $t('date') }} {{ $date }}</div>
                @if ($credit && $invoice['reverses'])<div class="muted">{{ $t('reverses', ['invoice' => str_replace('-', ' ', $invoice['reverses'])]) }}</div>@endif
                <div class="muted">{{ $t('reference', ['reference' => $invoice['reference']]) }}</div>
            </td>
            <td class="num">@if ($invoice['paid'] && ! $credit)<span class="stamp">{{ $t('paid_'.($invoice['payment'] ?? 'card')) }}</span>@endif</td>
        </tr>
    </table>

    <table class="parties">
        <tr>
            <td>
                <p class="label">{{ $t('seller') }}</p>
                <div class="name">{{ $invoice['seller']['name'] }}</div>
                <div style="white-space: pre-line">{{ $invoice['seller']['address'] }}</div>
                @if ($invoice['seller']['tax_id'])<div>{{ $t('tax_id') }} {{ $invoice['seller']['tax_id'] }}</div>@endif
                @if ($invoice['seller']['registration'])<div>{{ $t('registration') }} {{ $invoice['seller']['registration'] }}</div>@endif
                @if ($invoice['seller']['email'])<div>{{ $invoice['seller']['email'] }}</div>@endif
            </td>
            <td>
                <p class="label">{{ $t('buyer') }}</p>
                <div class="name">{{ $invoice['buyer']['name'] }}</div>
                @if ($invoice['buyer']['address'])<div>{{ $invoice['buyer']['address'] }}</div>@endif
                @if ($invoice['buyer']['tax_id'])<div>{{ $t('tax_id') }} {{ $invoice['buyer']['tax_id'] }}</div>@endif
                @if ($invoice['buyer']['registration'])<div>{{ $t('registration') }} {{ $invoice['buyer']['registration'] }}</div>@endif
                @if ($invoice['buyer']['email'])<div>{{ $invoice['buyer']['email'] }}</div>@endif
            </td>
        </tr>
    </table>

    <table class="lines">
        <thead><tr><th>{{ $t('description') }}</th><th class="num">{{ $t('quantity') }}</th><th class="num">{{ $t('unit') }}</th><th class="num">{{ $t('vat_rate') }}</th><th class="num">{{ $t('net') }}</th><th class="num">{{ $t('amount') }}</th></tr></thead>
        <tbody>
            @foreach ($invoice['lines'] as $line)
                <tr><td>{{ $line['name'] }}</td><td class="num">{{ $line['quantity'] }}</td><td class="num">{{ $line['unit'] }}</td><td class="num">{{ $line['vat'] }}</td><td class="num">{{ $line['net'] }}</td><td class="num">{{ $line['total'] }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>{{ $t('subtotal') }}</td><td class="num">{{ $invoice['net'] }}</td></tr>
        @foreach ($invoice['rates'] as $rate)
            <tr><td>{{ $t('vat_at', ['rate' => $rate['percent']]) }}</td><td class="num">{{ $rate['vat'] }}</td></tr>
        @endforeach
        <tr class="grand"><td>{{ $t('total') }}</td><td class="num">{{ $invoice['total'] }}</td></tr>
    </table>

    @if (($invoice['notes'] ?? '') !== '')<div class="notes">{{ $invoice['notes'] }}</div>@endif
</body>
</html>
