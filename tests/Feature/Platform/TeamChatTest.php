<?php

declare(strict_types=1);

use App\Modules\Platform\Chat\FakeChat;
use App\Modules\Platform\Chat\SlackChat;
use App\Modules\Platform\Chat\TeamsChat;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Contracts\StaffNotifier;
use App\Modules\Platform\Data\AlertType;
use App\Modules\Platform\Data\ChatMessage;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\WebResponse;
use App\Modules\Platform\Models\Integration;

/** A PublicWeb that keeps what was posted and answers 200. */
function chatWeb(): PublicWeb
{
    return new class implements PublicWeb
    {
        /** @var list<array{url: string, body: string}> */
        public array $posts = [];

        public function get(string $url, int $maxBytes = 5_000_000, array $headers = []): ?WebResponse
        {
            return null;
        }

        public function download(string $url, int $maxBytes): ?WebResponse
        {
            return null;
        }

        public function post(string $url, string $body, array $headers = [], int $timeout = 10, int $maxBytes = 65_536): WebResponse
        {
            $this->posts[] = ['url' => $url, 'body' => $body];

            return new WebResponse($url, 200, [], 'ok');
        }

        public function delete(string $url, array $headers = [], int $timeout = 10): ?WebResponse
        {
            return null;
        }

        public function allows(string $url): bool
        {
            return true;
        }
    };
}

beforeEach(function (): void {
    FakeChat::$posted = [];
    resolve(Drivers::class)->register(new DriverDefinition(DriverFamily::Chat, FakeChat::KEY, 'Fake', FakeChat::class));
});

it('posts the kinds of alert the chat asked for, once, in the newsroom’s language', function (): void {
    Integration::query()->create(['family' => DriverFamily::Chat, 'driver' => FakeChat::KEY, 'is_enabled' => true, 'is_default' => true, 'credentials' => ['alert_signoff_requested' => true]]);
    $editor = adminUser();
    $other = adminUser();
    $other->forceFill(['locale' => 'en'])->save();
    $notifier = resolve(StaffNotifier::class);

    $notifier->notify([$editor->id, $other->id], AlertType::SignoffRequested, 'Podul de la Tulcea', static fn (): string => (string) __('platform.security.language'), 'https://newsforge.test/admin/content/articles/1/edit');
    $notifier->notify([$editor->id], AlertType::Assigned, 'Nu ajunge în chat', null, 'https://newsforge.test/admin/planning');

    expect(FakeChat::$posted)->toHaveCount(1)
        ->and(FakeChat::$posted[0]->label)->toBe('Așteaptă aprobarea')
        ->and(FakeChat::$posted[0]->title)->toBe('Podul de la Tulcea')
        ->and(FakeChat::$posted[0]->body)->toBe('Limba administrării');
});

it('posts nothing while the chat is switched off', function (): void {
    Integration::query()->create(['family' => DriverFamily::Chat, 'driver' => FakeChat::KEY, 'is_enabled' => false, 'is_default' => true, 'credentials' => ['alert_ready' => true]]);

    resolve(StaffNotifier::class)->notify([adminUser()->id], AlertType::Ready, 'Gata', null, '/admin');

    expect(FakeChat::$posted)->toBe([]);
});

it('sends Slack text with people’s words kept as text, and only to Slack’s own address', function (): void {
    $web = chatWeb();
    $message = new ChatMessage('Gata de publicare', 'Ploi <b>& vânt</b>', 'Desk <!channel>', 'https://newsforge.test/admin/x', 'Ana');

    expect(new SlackChat(new DriverConfig('slack', ['webhook_url' => 'https://hooks.slack.com/services/T0/B0/xyz']), $web)->post($message))->toBeTrue();
    $text = json_decode($web->posts[0]['body'], true)['text'];
    expect($web->posts[0]['url'])->toBe('https://hooks.slack.com/services/T0/B0/xyz')
        ->and($text)->toContain('<https://newsforge.test/admin/x|Ploi &lt;b&gt;&amp; vânt&lt;/b&gt;>')
        ->and($text)->toContain('Desk &lt;!channel&gt;')->not->toContain('<!channel>');

    expect(new SlackChat(new DriverConfig('slack', ['webhook_url' => 'https://example.com/services/x']), $web)->post($message))->toBeFalse()
        ->and(new SlackChat(new DriverConfig('slack', ['webhook_url' => 'http://hooks.slack.com/services/x']), $web)->post($message))->toBeFalse()
        ->and($web->posts)->toHaveCount(1);
});

it('sends Teams an Adaptive Card with a button to the story', function (): void {
    $web = chatWeb();
    $chat = new TeamsChat(new DriverConfig('teams', ['webhook_url' => 'https://prod-12.westeurope.logic.azure.com/workflows/abc/triggers/manual/paths/invoke?sig=x']), $web);

    expect($chat->post(new ChatMessage('Gata de publicare', 'Ploi', null, 'https://newsforge.test/admin/x')))->toBeTrue();
    $card = json_decode($web->posts[0]['body'], true)['attachments'][0];
    expect($card['contentType'])->toBe('application/vnd.microsoft.card.adaptive')
        ->and($card['content']['body'][1]['text'])->toBe('Ploi')
        ->and($card['content']['actions'][0]['url'])->toBe('https://newsforge.test/admin/x');

    expect(new TeamsChat(new DriverConfig('teams', ['webhook_url' => 'https://attacker.example/logic.azure.com']), $web)->checkConnection()->passed())->toBeFalse();
});
