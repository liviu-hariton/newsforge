<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments\Drivers\Support;

/**
 * The page that hands the buyer to a hosted-form gateway: a form of signed
 * fields posted to the bank, submitted at once, with a button for browsers
 * without JavaScript. Every value is escaped.
 */
final class HostedForm
{
    /** @param array<string, string> $fields */
    public static function html(string $action, array $fields): string
    {
        $inputs = '';

        foreach ($fields as $name => $value) {
            $inputs .= '<input type="hidden" name="'.e($name).'" value="'.e($value).'">';
        }

        return '<!doctype html><html lang="'.e(app()->getLocale()).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>'.e(__('membership.payment.to_bank')).'</title>'
            .'<style>body{font:16px/1.5 system-ui,sans-serif;margin:0;display:grid;place-items:center;min-height:100vh;background:#fff;color:#1a1a1a}main{padding:24px;text-align:center}button{font:inherit;padding:10px 20px;margin-top:12px;cursor:pointer}</style></head>'
            .'<body><main><p>'.e(__('membership.payment.to_bank')).'</p>'
            .'<form id="to-bank" method="post" action="'.e($action).'">'.$inputs.'<noscript><button type="submit">'.e(__('membership.payment.to_bank_button')).'</button></noscript></form></main>'
            .'<script>document.getElementById("to-bank").submit();</script></body></html>';
    }
}
