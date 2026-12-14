<?php

declare(strict_types=1);

namespace App\Modules\Platform\Chat;

use App\Modules\Platform\Data\ChatMessage;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\WebResponse;

/**
 * A chat reached through an incoming-webhook address that the newsroom
 * creates in the chat itself. The address is a secret: whoever holds it can
 * post to the channel. The class has `$config` (DriverConfig) and `$web` (PublicWeb).
 */
trait PostsToWebhook
{
    public function post(ChatMessage $message): bool
    {
        $url = $this->url();

        if ($url === null) {
            return false;
        }

        $response = $this->web->post($url, (string) json_encode($this->payload($message), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ['Content-Type' => 'application/json']);

        return $response instanceof WebResponse && $response->ok();
    }

    public function checkConnection(): CheckReport
    {
        $url = $this->url();
        $steps = [new CheckStep('address', $url !== null ? CheckStep::PASSED : CheckStep::FAILED)];

        if ($url !== null) {
            $sent = $this->post(new ChatMessage((string) __('platform.chat.test_label'), (string) __('platform.chat.test_title'), (string) __('platform.chat.test_body'), url('/admin')));
            $steps[] = new CheckStep('post', $sent ? CheckStep::PASSED : CheckStep::FAILED);
        }

        return new CheckReport($steps, 'platform.chat.steps');
    }

    /** @return array<string, mixed> */
    abstract protected function payload(ChatMessage $message): array;

    /** Whether the address belongs to this chat service. */
    abstract protected function accepts(string $host): bool;

    /** The webhook address, when it is https on this service's own hosts. */
    private function url(): ?string
    {
        $url = trim($this->config->string('webhook_url'));
        $host = parse_url($url, PHP_URL_HOST);

        return parse_url($url, PHP_URL_SCHEME) === 'https' && is_string($host) && $this->accepts(strtolower($host)) ? $url : null;
    }
}
