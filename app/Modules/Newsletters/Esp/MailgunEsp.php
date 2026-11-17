<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Esp;

use App\Modules\Newsletters\Contracts\EmailServiceProvider;
use App\Modules\Newsletters\Contracts\ReportsDeliveryProblems;
use App\Modules\Newsletters\Data\DeliveryProblem;
use App\Modules\Newsletters\Data\OutgoingEmail;
use App\Modules\Newsletters\Data\SendResult;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\IntegrationLog;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\IncomingWebhook;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/** Mailgun's messages API (EU or US region); webhooks are checked against the signing key. */
final readonly class MailgunEsp implements ChecksConnection, EmailServiceProvider, ReportsDeliveryProblems
{
    /** Mailgun's own advice: refuse signatures older than this. */
    private const int SIGNATURE_SECONDS = 900;

    public function __construct(public DriverConfig $config, private IntegrationLog $log) {}

    public function send(array $emails): array
    {
        $results = [];

        foreach ($emails as $email) {
            $results[] = $this->one($email);
        }

        return $results;
    }

    public function verify(IncomingWebhook $webhook): bool
    {
        $payload = json_decode($webhook->body, true);
        $signature = is_array($payload) && is_array($payload['signature'] ?? null) ? $payload['signature'] : [];
        $timestamp = $signature['timestamp'] ?? null;
        $token = $signature['token'] ?? null;
        $given = $signature['signature'] ?? null;
        $key = $this->config->string('webhook_signing_key');

        if ($key === '' || ! is_string($token) || ! is_string($given) || ! is_numeric($timestamp) || abs(time() - (int) $timestamp) > self::SIGNATURE_SECONDS) {
            return false;
        }

        // The signature covers only the timestamp and token, not the event: each token works once.
        return hash_equals(hash_hmac('sha256', $timestamp.$token, $key), $given) && Cache::add('mailgun-webhook:'.hash('sha256', $token), true, self::SIGNATURE_SECONDS * 2);
    }

    public function problems(IncomingWebhook $webhook): array
    {
        $payload = json_decode($webhook->body, true);
        $event = is_array($payload) && is_array($payload['event-data'] ?? null) ? $payload['event-data'] : [];
        $recipient = $event['recipient'] ?? null;
        $kind = match (true) {
            ($event['event'] ?? null) === 'complained' => 'complaint',
            ($event['event'] ?? null) === 'failed' && ($event['severity'] ?? null) === 'permanent' => 'bounce',
            default => null,
        };

        return $kind !== null && is_string($recipient) ? [new DeliveryProblem(Str::lower($recipient), $kind)] : [];
    }

    public function checkConnection(): CheckReport
    {
        try {
            $response = Http::timeout(10)->withBasicAuth('api', $this->config->string('api_key'))->acceptJson()->get($this->base().'/v3/domains/'.rawurlencode($this->config->string('domain')));
            $ok = $response->successful();

            return new CheckReport([new CheckStep('credentials', $ok ? CheckStep::PASSED : CheckStep::FAILED, $ok ? null : 'HTTP '.$response->status())], 'newsletters.esp.steps');
        } catch (Throwable $e) {
            return new CheckReport([new CheckStep('credentials', CheckStep::FAILED, $e->getMessage())], 'newsletters.esp.steps');
        }
    }

    private function one(OutgoingEmail $email): SendResult
    {
        $started = hrtime(true);
        $fields = [
            'from' => sprintf('%s <%s>', str_replace(['<', '>', '"'], '', $email->fromName), $this->config->string('sender_email')),
            'to' => $email->to,
            'subject' => $email->subject,
            'html' => $email->html,
            'text' => $email->text,
        ];

        foreach ($email->headers as $name => $value) {
            $fields['h:'.$name] = $value;
        }

        if ($email->reference !== null) {
            $fields['v:reference'] = $email->reference;
        }

        try {
            $response = Http::timeout(15)->retry(2, 500, throw: false)->asForm()->withBasicAuth('api', $this->config->string('api_key'))
                ->post($this->base().'/v3/'.rawurlencode($this->config->string('domain')).'/messages', $fields);
            $id = $response->json('id');
            $this->log->record(DriverFamily::Mail, 'mailgun', 'send', $email->reference, null, ['id' => $id], $response->status(), (int) ((hrtime(true) - $started) / 1_000_000), $response->successful() ? null : mb_substr($response->body(), 0, 300));

            return $response->successful() ? new SendResult(true, is_string($id) ? $id : null) : new SendResult(false, null, 'HTTP '.$response->status());
        } catch (Throwable $e) {
            report($e);

            return new SendResult(false, null, mb_substr($e->getMessage(), 0, 300));
        }
    }

    private function base(): string
    {
        return $this->config->bool('eu') ? 'https://api.eu.mailgun.net' : 'https://api.mailgun.net';
    }
}
