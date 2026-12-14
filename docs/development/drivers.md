# Drivers

Every outside service is a driver behind a contract (PLAN › Architecture). A module defines the contract and
registers its drivers; Platform keeps the newsroom's switches for them and the plumbing they share.

## Registering a driver

```php
$this->app->make(Drivers::class)->register(new DriverDefinition(
    DriverFamily::Mail, 'brevo', 'Brevo', BrevoDriver::class,
    fields: [CredentialField::secret('api_key', 'newsletters.brevo.api_key')],
    sandbox: true,
));
```

A registered driver is *implemented*; the newsroom makes it *available* in Settings → Integrations
(`integrations`: `is_enabled`, `is_default`, `sandbox`, `credentials` encrypted). `Platform\Contracts\Drivers`
gives `enabled()`, `default()` and `make($family, $key, Contract::class)`, which builds the class through the
container with a `DriverConfig` (`config` argument: credentials and sandbox). `make()` works for a switched-off
driver too, so what already used it can still be followed up. `CredentialField` types: `text`, `secret` (kept on blank, never
echoed), `number`, `switch`. A driver that implements `Platform\Contracts\ChecksConnection` gets a connection test
(a `CheckReport`).

## Shared plumbing

- `Platform\Contracts\IntegrationLog::record()` writes `integration_logs` with `Drivers\Redactor` taking out keys that
  look like passwords, secrets, tokens, keys, signatures, card data, IBANs and CNPs. A failed write never breaks the
  call.
- Webhooks: `POST /webhooks/{family}/{driver}` (outside the web group: no session, no CSRF; throttled) stores the
  call in `webhook_calls` as it arrived (headers without cookies or authorization, query, raw body), answers with
  the family handler's `acknowledgement()` (query parameters named `token`, `secret`, `key` or `signature` are stored
  only as `sha256:<hash>`, so drivers that take a secret in the address compare hashes), and queues `ProcessWebhook`, which runs the handler once
  (`processed_at`, under a row lock) and records `accepted`, `reference`, `message`. Handlers implement
  `Platform\Contracts\WebhookHandler` and register per family in `WebhookHandlers`; they verify through the driver
  and must be idempotent.

## Families

`App\Modules\Platform\Data\DriverFamily`: mail, payment, invoice, push, ai, tts (text to speech), transcription, wire (wire ingest), ads, social, chat (staff alerts in Slack or Microsoft Teams, `Platform\Contracts\TeamChat`) and signin (readers signing in with Google, Facebook or X). Search and storage have their own settings screens. Each module that uses a family defines its contract (for example `Newsletters\Contracts\EmailServiceProvider`) and registers its drivers, each with a fake for tests and a demo driver.
