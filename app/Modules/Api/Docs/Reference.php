<?php

declare(strict_types=1);

namespace App\Modules\Api\Docs;

use App\Modules\Api\Contracts\ApiResource;
use App\Modules\Api\Contracts\ApiResources;
use App\Modules\Api\Data\Field;
use App\Modules\Api\Data\ResourceSpec;
use App\Modules\Api\Webhooks\WebhookEvents;
use Illuminate\Support\Str;
use stdClass;

/**
 * The API's OpenAPI 3.1 document and Postman collection (v2.1), both built
 * from the resources' own specs and their lang texts, and the webhook events
 * from WebhookEvents: what the reference says is what the API does.
 */
final readonly class Reference
{
    public function __construct(private ApiResources $resources) {}

    /** @return array<string, mixed> */
    public function openApi(): array
    {
        $paths = [];
        $schemas = [];

        foreach ($this->resources->all() as $resource) {
            $spec = $resource->spec();
            $name = Str::studly($spec->key);
            $tag = $this->text($spec->text('title'));
            $schemas[$name] = $this->schema($spec, false);
            $one = ['$ref' => '#/components/schemas/'.$name];
            $collection = '/'.$spec->path();
            $item = $collection.'/{id}';

            foreach ($spec->operations as $operation) {
                $scope = $spec->key.':'.(in_array($operation, ['create', 'update'], true) ? 'write' : 'read');
                $base = [
                    'tags' => [$tag],
                    'operationId' => $operation.$name,
                    'summary' => __('api.docs.operations.'.$operation, ['what' => $tag]),
                    'description' => __('api.docs.scope', ['scope' => $scope]),
                    'security' => [['apiKey' => [$scope]]],
                ];

                match ($operation) {
                    'list' => $paths[$collection]['get'] = [...$base, 'description' => $this->text($spec->text('description')).' '.$base['description'],
                        'parameters' => $this->listParameters($spec),
                        'responses' => ['200' => $this->json(['type' => 'object', 'properties' => [
                            'data' => ['type' => 'array', 'items' => $one],
                            'meta' => ['$ref' => '#/components/schemas/PageMeta'],
                            'links' => ['$ref' => '#/components/schemas/PageLinks'],
                        ]], __('api.docs.responses.list')), ...$this->errors(['401', '403', '422', '429'])]],
                    'show' => $paths[$item]['get'] = [...$base, 'parameters' => [$this->idParameter()],
                        'responses' => ['200' => $this->json(['type' => 'object', 'properties' => ['data' => $one]], __('api.docs.responses.show')), ...$this->errors(['401', '403', '404', '429'])]],
                    'create' => $paths[$collection]['post'] = [...$base, 'requestBody' => $this->body($spec, true),
                        'responses' => ['201' => $this->json(['type' => 'object', 'properties' => ['data' => $one]], __('api.docs.responses.created')), ...$this->errors(['401', '403', '409', '422', '429'])]],
                    'update' => $paths[$item]['patch'] = [...$base, 'parameters' => [$this->idParameter()], 'requestBody' => $this->body($spec, false),
                        'responses' => ['200' => $this->json(['type' => 'object', 'properties' => ['data' => $one]], __('api.docs.responses.updated')), ...$this->errors(['401', '403', '404', '409', '422', '429'])]],
                    default => null,
                };
            }
        }

        $webhooks = [];

        foreach (WebhookEvents::ALL as $event) {
            $webhooks[$event] = ['post' => [
                'summary' => WebhookEvents::label($event),
                'description' => __('api.docs.webhook_signature'),
                'parameters' => [
                    ['name' => 'Newsforge-Event', 'in' => 'header', 'required' => true, 'schema' => ['type' => 'string', 'const' => $event]],
                    ['name' => 'Newsforge-Delivery', 'in' => 'header', 'required' => true, 'description' => __('api.docs.webhook_delivery'), 'schema' => ['type' => 'string', 'format' => 'uuid']],
                    ['name' => 'Newsforge-Signature', 'in' => 'header', 'required' => true, 'description' => __('api.docs.webhook_signature'), 'schema' => ['type' => 'string', 'example' => 't=1765300000,v1=5257a869e7ecebeda32affa62cdca3fa51cad7e77a0e56ff536d0ce8e108d8bd']],
                ],
                'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => [
                    'type' => 'object',
                    'required' => ['id', 'event', 'created_at', 'data'],
                    'properties' => [
                        'id' => ['type' => 'string', 'format' => 'uuid'],
                        'event' => ['type' => 'string', 'const' => $event],
                        'created_at' => ['type' => 'string', 'format' => 'date-time'],
                        'data' => ['type' => 'object', 'properties' => WebhookEvents::schema($event)],
                    ],
                ]]]],
                'responses' => ['2XX' => ['description' => __('api.docs.webhook_ok')]],
            ]];
        }

        return [
            'openapi' => '3.1.0',
            'info' => ['title' => __('api.docs.title', ['site' => config()->string('app.name')]), 'version' => '1', 'description' => __('api.docs.description')],
            'servers' => [['url' => url('/api/v1')]],
            'security' => [['apiKey' => []]],
            'tags' => array_values(array_map(fn (ApiResource $resource): array => ['name' => $this->text($resource->spec()->text('title')), 'description' => $this->text($resource->spec()->text('description'))], $this->resources->all())),
            'paths' => $paths === [] ? new stdClass : $paths,
            'webhooks' => $webhooks,
            'components' => [
                'securitySchemes' => ['apiKey' => ['type' => 'http', 'scheme' => 'bearer', 'description' => __('api.docs.auth')]],
                'schemas' => [
                    ...$schemas,
                    'PageMeta' => ['type' => 'object', 'properties' => ['page' => ['type' => 'integer'], 'per_page' => ['type' => 'integer'], 'total' => ['type' => 'integer'], 'last_page' => ['type' => 'integer']]],
                    'PageLinks' => ['type' => 'object', 'properties' => ['next' => ['type' => ['string', 'null']], 'prev' => ['type' => ['string', 'null']]]],
                    'Error' => ['type' => 'object', 'required' => ['error', 'message'], 'properties' => ['error' => ['type' => 'string'], 'message' => ['type' => 'string']]],
                    'ValidationError' => ['type' => 'object', 'properties' => ['message' => ['type' => 'string'], 'errors' => ['type' => 'object', 'additionalProperties' => ['type' => 'array', 'items' => ['type' => 'string']]]]],
                ],
            ],
        ];
    }

    /**
     * The same API as a Postman collection: a folder per resource, a request per operation with an example body; the
     * site's address and the key are collection variables.
     *
     * @return array<string, mixed>
     */
    public function postman(): array
    {
        $folders = [];

        foreach ($this->resources->all() as $resource) {
            $spec = $resource->spec();
            $tag = $this->text($spec->text('title'));
            $items = [];

            foreach ($spec->operations as $operation) {
                $items[] = match ($operation) {
                    'list' => $this->request(__('api.docs.operations.list', ['what' => $tag]), 'GET', [$spec->path()], null, array_map(fn (Field $f): array => ['key' => $f->name, 'value' => '', 'disabled' => true, 'description' => $this->text($spec->text('filters.'.$f->name))], $spec->filters)),
                    'show' => $this->request(__('api.docs.operations.show', ['what' => $tag]), 'GET', [$spec->path(), ':id']),
                    'create' => $this->request(__('api.docs.operations.create', ['what' => $tag]), 'POST', [$spec->path()], $this->example($spec), [], $spec->uploads()),
                    default => $this->request(__('api.docs.operations.update', ['what' => $tag]), 'PATCH', [$spec->path(), ':id'], $this->example($spec), [], $spec->uploads()),
                };
            }

            $folders[] = ['name' => $tag, 'description' => $this->text($spec->text('description')), 'item' => $items];
        }

        return [
            'info' => ['name' => __('api.docs.title', ['site' => config()->string('app.name')]), 'description' => __('api.docs.description'), 'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json'],
            'auth' => ['type' => 'bearer', 'bearer' => [['key' => 'token', 'value' => '{{api_key}}', 'type' => 'string']]],
            'variable' => [['key' => 'base_url', 'value' => url('/api/v1')], ['key' => 'api_key', 'value' => '']],
            'item' => $folders,
        ];
    }

    /** @return array<string, mixed> */
    private function schema(ResourceSpec $spec, bool $writing): array
    {
        $properties = [];
        $required = [];

        foreach ($writing ? $spec->writableFields() : array_filter($spec->fields, static fn (Field $f): bool => ! $f->writeOnly) as $field) {
            $properties[$field->name] = $field->schema($this->text($spec->text('fields.'.$field->name)));

            if ($writing && $field->required) {
                $required[] = $field->name;
            }
        }

        return ['type' => 'object', 'properties' => $properties, ...($required === [] ? [] : ['required' => $required])];
    }

    /** @return array<string, mixed> */
    private function body(ResourceSpec $spec, bool $creating): array
    {
        $schema = $this->schema($spec, true);

        if (! $creating) {
            unset($schema['required']);
        }

        // Read and write marks do not belong in a request.
        $properties = [];

        foreach ($spec->writableFields() as $name => $field) {
            $property = $field->schema($this->text($spec->text('fields.'.$name)));
            unset($property['readOnly'], $property['writeOnly']);
            $properties[$name] = $property;
        }

        $schema['properties'] = $properties;

        return ['required' => true, 'content' => [$spec->uploads() ? 'multipart/form-data' : 'application/json' => ['schema' => $schema]]];
    }

    /** @return list<array<string, mixed>> */
    private function listParameters(ResourceSpec $spec): array
    {
        $parameters = [
            ['name' => 'page', 'in' => 'query', 'description' => __('api.docs.params.page'), 'schema' => ['type' => 'integer', 'minimum' => 1, 'default' => 1]],
            ['name' => 'per_page', 'in' => 'query', 'description' => __('api.docs.params.per_page'), 'schema' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25]],
            ['name' => 'sort', 'in' => 'query', 'description' => __('api.docs.params.sort'), 'schema' => ['type' => 'string', 'enum' => $spec->sorts, 'default' => $spec->sorts[0]]],
        ];

        foreach ($spec->filters as $filter) {
            $schema = $filter->schema($this->text($spec->text('filters.'.$filter->name)));
            $description = $schema['description'];
            unset($schema['description'], $schema['readOnly']);
            $parameters[] = ['name' => $filter->name, 'in' => 'query', 'description' => $description, 'schema' => $schema];
        }

        return $parameters;
    }

    /** @return array<string, mixed> */
    private function idParameter(): array
    {
        return ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']];
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private function json(array $schema, string $description): array
    {
        return ['description' => $description, 'content' => ['application/json' => ['schema' => $schema]]];
    }

    /**
     * @param  list<string>  $statuses
     * @return array<string, mixed>
     */
    private function errors(array $statuses): array
    {
        $errors = [];

        foreach ($statuses as $status) {
            $errors[$status] = $this->json(['$ref' => '#/components/schemas/'.($status === '422' ? 'ValidationError' : 'Error')], __('api.docs.responses.'.$status));
        }

        return $errors;
    }

    /** @return array<string, mixed> an example body from the writable fields' examples */
    private function example(ResourceSpec $spec): array
    {
        $example = [];

        foreach ($spec->writableFields() as $field) {
            if ($field->example !== null) {
                $example[$field->name] = $field->example;
            }
        }

        return $example;
    }

    /**
     * @param  list<string>  $segments
     * @param  array<string, mixed>|null  $body
     * @param  list<array<string, mixed>>  $query
     * @return array<string, mixed>
     */
    private function request(string $name, string $method, array $segments, ?array $body = null, array $query = [], bool $multipart = false): array
    {
        $url = ['raw' => '{{base_url}}/'.implode('/', $segments), 'host' => ['{{base_url}}'], 'path' => $segments];

        if ($query !== []) {
            $url['query'] = $query;
        }

        if (in_array(':id', $segments, true)) {
            $url['variable'] = [['key' => 'id', 'value' => '1']];
        }

        $headers = [['key' => 'Accept', 'value' => 'application/json']];
        $request = ['method' => $method, 'header' => $headers, 'url' => $url];

        if ($body !== null) {
            $request['body'] = $multipart
                ? ['mode' => 'formdata', 'formdata' => array_map(static fn (string $key, mixed $value): array => ['key' => $key, 'value' => is_scalar($value) ? (string) $value : '', 'type' => 'text'], array_keys($body), $body)]
                : ['mode' => 'raw', 'raw' => (string) json_encode($body === [] ? new stdClass : $body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'options' => ['raw' => ['language' => 'json']]];
        }

        return ['name' => $name, 'request' => $request];
    }

    private function text(string $key): string
    {
        $text = __($key);

        return is_string($text) ? $text : '';
    }
}
