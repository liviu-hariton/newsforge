# The REST API

`/api/v1` is built from resources the modules declare. The Api module owns the plumbing: keys, scopes, routing, validation, paging, errors, rate limits, the OpenAPI document, the Postman collection and webhooks. A module owns what its records look like and who may change them. Using it is covered in [The API and webhooks](../admin/api.md).

## Adding a resource

A resource implements `App\Modules\Api\Contracts\ApiResource` and lives in its module's `Api/` folder. Its `spec()` is the single declaration everything else is generated from:

```php
public function spec(): ResourceSpec
{
    return new ResourceSpec(
        key: 'polls',                                   // the path (/api/v1/polls) and the scopes (polls:read, polls:write)
        fields: [
            Field::make('id', 'integer'),
            Field::make('question', 'string')->writable(required: true)->max(300),
            Field::make('closes_at', 'datetime')->writable()->nullable(),
            Field::make('options', 'strings')->writable(required: true),
        ],
        filters: [Field::make('locale', 'enum')->enum(['ro', 'en'])],
        operations: ['list', 'show', 'create'],         // default: list and show
        sorts: ['-id', 'id'],                           // the first is the default
        scopes: ['results'],                            // extra scopes: polls:results
        order: 70,                                      // place in the reference and the key form
    );
}
```

- **Field types**: `string`, `text`, `integer`, `boolean`, `datetime`, `enum`, `strings`, `integers`, `object`, `objects`, `file`. A `file` field makes the request body `multipart/form-data`. `writeOnly()` marks a field that is sent but never shown (an upload).
- **Validation** comes from the writable fields (type, `required`, `nullable`, `max`, `enum`, extra `rules()`). A record never reaches `create()` or `update()` with an unknown or invalid field. On `update` (a `PATCH`) only the fields sent arrive.
- **Every text is a lang key**: `api.resources.{key}.title`, `.description`, `.fields.{name}` and `.filters.{name}`, in `lang/en/api.php` and `lang/ro/api.php`. A test fails when one is missing.
- `list()` returns an `ApiPage` (the records and the total); use `ApiQuery::order()`, `offset()`, `perPage` and `filter()`. `show()` and `update()` return `null` for a record the caller may not see, which becomes a `404`.
- A record has exactly the spec's readable fields (a test checks every resource).
- Register it in the module's service provider `boot()`:

  ```php
  $this->app->make(ApiResources::class)->add(PollsResource::class);
  ```

The routes, scopes on the key form, OpenAPI paths and schemas, and Postman requests follow with no other change.

## Who may do what

- The Api module checks the key (valid, not expired, its owner still holds `api.manage`) and the scope (`polls:read` for `GET`, `polls:write` for `POST`/`PATCH`, `405` for an operation the spec does not list).
- The resource checks the **person**: `$caller->permits(Permission::PollsManage->value)` and the record's own rules, at call time, since a key is never more than its owner. Refuse with `throw ApiRefusal::forbidden()` (`403 not_permitted`) or `new ApiRefusal('code', 409)`, with the code's message in `api.errors.{code}`.
- Reads show what is public on the site and nothing more. Article text goes through `AccessPolicy::forApi()`; private media, contact details, drafts and embargoed records stay out.
- Writes go through the module's own Actions, like a controller.

## Webhooks

An event a partner should hear about is mapped in `App\Modules\Api\Webhooks\ArticleEvents` (listening to the Content events) and queued with `QueueWebhook::handle($event, $data)`, after the transaction commits. Add the event name to `WebhookEvents::SUBSCRIBABLE`, its label to `api.webhooks.events` and its data to `WebhookEvents::schema()`, which feeds the OpenAPI `webhooks` section. A payload carries ids and public facts only, never text behind the paywall. Deliveries go out through `Platform\Contracts\PublicWeb::post()`, which refuses private addresses and follows no redirects.
