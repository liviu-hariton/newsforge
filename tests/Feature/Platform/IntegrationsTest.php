<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\IntegrationLog;
use App\Modules\Platform\Data\CredentialField;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Drivers\Redactor;
use App\Modules\Platform\Models\Integration;
use Illuminate\Support\Facades\DB;

/*
| Settings → Integrations: switching drivers on, credentials kept encrypted
| and never shown back, one default per family; the redacting call log.
*/
final readonly class ExamplePayment
{
    public function __construct(public DriverConfig $config) {}
}

beforeEach(function (): void {
    resolve(Drivers::class)->register(new DriverDefinition(DriverFamily::Payment, 'example', 'Exemplu Plăți', ExamplePayment::class, [
        CredentialField::text('username', 'platform.integrations.title'),
        CredentialField::secret('password', 'platform.integrations.credentials'),
        CredentialField::switch('cod', 'platform.integrations.state'),
    ], sandbox: true));
});

it('switches a driver on with its credentials, keeps a secret left blank, and never shows it back', function (): void {
    $admin = adminUser();
    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

    $this->get(route('admin.settings.integrations.index'))->assertOk()->assertSee('Exemplu Plăți');
    $this->get(route('admin.settings.integrations.edit', ['payment', 'example']))->assertOk()->assertSee('/webhooks/payment/example');

    $this->put(route('admin.settings.integrations.update', ['payment', 'example']), ['is_enabled' => '1', 'credentials' => ['username' => 'redactie']])
        ->assertSessionHasErrors('credentials.password');

    $this->put(route('admin.settings.integrations.update', ['payment', 'example']), ['is_enabled' => '1', 'is_default' => '1', 'sandbox' => '1', 'credentials' => ['username' => 'redactie', 'password' => 's3cret-value', 'cod' => '1']])
        ->assertSessionHasNoErrors();
    $this->put(route('admin.settings.integrations.update', ['payment', 'example']), ['is_enabled' => '1', 'is_default' => '1', 'credentials' => ['username' => 'redactie2', 'password' => '']]);

    $integration = Integration::query()->sole();
    $config = resolve(Drivers::class)->config(DriverFamily::Payment, 'example');

    expect($config->string('password'))->toBe('s3cret-value')
        ->and($config->string('username'))->toBe('redactie2')
        ->and($integration->is_default)->toBeTrue()
        ->and((string) DB::table('integrations')->value('credentials'))->not->toContain('s3cret-value')
        ->and(resolve(Drivers::class)->default(DriverFamily::Payment)?->key)->toBe('example')
        ->and(resolve(Drivers::class)->make(DriverFamily::Payment, 'example', ExamplePayment::class)->config->string('username'))->toBe('redactie2');

    $this->get(route('admin.settings.integrations.edit', ['payment', 'example']))->assertDontSee('s3cret-value')->assertSee('Salvat: lasă gol ca să rămână');

    $this->put(route('admin.settings.integrations.update', ['payment', 'example']), ['is_enabled' => '0', 'credentials' => ['username' => 'redactie2'], 'clear' => ['password' => '1']]);
    expect(resolve(Drivers::class)->config(DriverFamily::Payment, 'example')->string('password'))->toBe('')
        ->and(resolve(Drivers::class)->enabled(DriverFamily::Payment))->toBe([]);
});

it('asks for the password again before showing credentials, and keeps them from staff without settings rights', function (): void {
    $this->actingAs(adminUser())->get(route('admin.settings.integrations.edit', ['payment', 'example']))->assertRedirect(route('password.confirm'));
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.settings.integrations.index'))->assertForbidden();
});

it('logs calls to outside services without their secrets', function (): void {
    resolve(IntegrationLog::class)->record(DriverFamily::Payment, 'example', 'charge', 'GD-2026-000001', ['user' => 'redactie', 'Password' => 'x', 'card' => ['pan' => '4111'], 'nested' => ['api_key' => 'k']], ['awb' => '123']);

    $row = DB::table('integration_logs')->sole();

    expect(json_decode((string) $row->request, true))->toEqual(['user' => 'redactie', 'Password' => '[redacted]', 'card' => '[redacted]', 'nested' => ['api_key' => '[redacted]']])
        ->and($row->reference)->toBe('GD-2026-000001');
});

it('keeps readers\' personal data out of the call log', function (): void {
    $clean = Redactor::redact([
        'amount' => 6990,
        'customer_email' => 'ana@example.ro',
        'customerIp' => '10.0.0.1',
        'billing' => ['email' => 'ana@example.ro', 'phone' => '0740', 'firstName' => 'Ana'],
        'order' => ['buyer' => ['email' => 'ana@example.ro'], 'description' => 'Membru, lunar'],
        'fname' => 'Ana',
        'name' => 'Ana Vasile',
    ]);

    expect(json_encode($clean))->not->toContain('ana@example.ro')->not->toContain('0740')->not->toContain('Ana')->not->toContain('10.0.0.1')
        ->and($clean['amount'])->toBe(6990)->and($clean['order']['description'])->toBe('Membru, lunar');
});
