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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Brevo's transactional API. Brevo does not sign its webhooks: the webhook
 * address carries a secret (`?token=`), set in Settings → Integrations.
 */
final readonly class BrevoEsp implements ChecksConnection, EmailServiceProvider, ReportsDeliveryProblems
{
    private const string API = 'https://api.brevo.com/v3';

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
        // The secret reaches us only as its hash: the webhook log never keeps it (Platform's WebhookController).
        $token = $webhook->query['token'] ?? null;
        $expected = $this->config->string('webhook_token');

        return $expected !== '' && is_string($token) && hash_equals('sha256:'.hash('sha256', $expected), $token);
    }

    public function problems(IncomingWebhook $webhook): array
    {
        $payload = json_decode($webhook->body, true);
        $events = is_array($payload) && array_is_list($payload) ? $payload : [$payload];
        $problems = [];

        foreach ($events as $event) {
            $kind = is_array($event) ? match ($event['event'] ?? null) {
                'hard_bounce', 'invalid_email', 'blocked' => 'bounce', 'spam' => 'complaint', default => null
            } : null;

            if ($kind !== null && is_array($event) && is_string($event['email'] ?? null)) {
                $problems[] = new DeliveryProblem(Str::lower($event['email']), $kind);
            }
        }

        return $problems;
    }

    public function checkConnection(): CheckReport
    {
        try {
            $response = Http::timeout(10)->withHeaders(['api-key' => $this->config->string('api_key')])->acceptJson()->get(self::API.'/account');
            $ok = $response->successful();

            return new CheckReport([new CheckStep('credentials', $ok ? CheckStep::PASSED : CheckStep::FAILED, $ok ? null : 'HTTP '.$response->status())], 'newsletters.esp.steps');
        } catch (Throwable $e) {
            return new CheckReport([new CheckStep('credentials', CheckStep::FAILED, $e->getMessage())], 'newsletters.esp.steps');
        }
    }

    private function one(OutgoingEmail $email): SendResult
    {
        $started = hrtime(true);

        try {
            $response = Http::timeout(15)->retry(2, 500, throw: false)->withHeaders(['api-key' => $this->config->string('api_key')])->acceptJson()->post(self::API.'/smtp/email', [
                'sender' => ['name' => $email->fromName, 'email' => $this->config->string('sender_email')],
                'to' => [['email' => $email->to]],
                'subject' => $email->subject,
                'htmlContent' => $email->html,
                'textContent' => $email->text,
                'headers' => $email->headers === [] ? null : $email->headers,
                'tags' => $email->reference !== null ? [Str::before($email->reference, '-sub-')] : null,
            ]);
            $id = $response->json('messageId');
            $this->log->record(DriverFamily::Mail, 'brevo', 'send', $email->reference, null, ['messageId' => $id], $response->status(), (int) ((hrtime(true) - $started) / 1_000_000), $response->successful() ? null : mb_substr($response->body(), 0, 300));

            return $response->successful() ? new SendResult(true, is_string($id) ? $id : null) : new SendResult(false, null, 'HTTP '.$response->status());
        } catch (Throwable $e) {
            report($e);

            return new SendResult(false, null, mb_substr($e->getMessage(), 0, 300));
        }
    }
}
