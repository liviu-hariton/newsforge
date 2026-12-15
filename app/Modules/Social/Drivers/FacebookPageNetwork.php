<?php

declare(strict_types=1);

namespace App\Modules\Social\Drivers;

use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Social\Contracts\SocialNetwork;
use App\Modules\Social\Data\SocialMessage;
use App\Modules\Social\Data\SocialReceipt;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * A Facebook Page: its id and a long-lived Page access token with pages_manage_posts. Calls go to the Graph API
 * without a version in the path, so they follow the app's own version setting and never expire with one.
 */
final readonly class FacebookPageNetwork implements ChecksConnection, SocialNetwork
{
    public const string KEY = 'facebook';

    public const string GRAPH = 'https://graph.facebook.com';

    public function __construct(private DriverConfig $config) {}

    public function post(SocialMessage $message): SocialReceipt
    {
        $response = Http::acceptJson()->timeout(20)->asForm()->post(self::GRAPH.'/'.$this->page().'/feed', [
            'message' => $message->text,
            'link' => $message->url,
            'access_token' => $this->config->string('page_token'),
        ]);
        $id = $response->json('id');

        if (! $response->successful() || ! is_string($id)) {
            throw new RuntimeException($this->reason($response));
        }

        return new SocialReceipt($id, 'https://www.facebook.com/'.$id);
    }

    public function delete(string $remoteId): void
    {
        $response = Http::acceptJson()->timeout(20)->delete(self::GRAPH.'/'.rawurlencode($remoteId).'?'.http_build_query(['access_token' => $this->config->string('page_token')]));

        if (! $response->successful()) {
            throw new RuntimeException($this->reason($response));
        }
    }

    public function checkConnection(): CheckReport
    {
        $ok = false;

        try {
            $ok = Http::acceptJson()->timeout(20)->get(self::GRAPH.'/'.$this->page(), ['fields' => 'name', 'access_token' => $this->config->string('page_token')])->successful();
        } catch (RuntimeException) {
        }

        return new CheckReport([new CheckStep('account', $ok ? CheckStep::PASSED : CheckStep::FAILED)], 'social.steps');
    }

    private function page(): string
    {
        $page = trim($this->config->string('page_id'));

        if (preg_match('/^\d+$/', $page) !== 1) {
            throw new RuntimeException((string) __('social.errors.page'));
        }

        return $page;
    }

    private function reason(Response $response): string
    {
        $error = $response->json('error.message');

        return 'Facebook '.$response->status().(is_string($error) ? ': '.$error : '');
    }
}
