<?php

declare(strict_types=1);

namespace App\Modules\Api\Http\Controllers;

use App\Modules\Api\Contracts\ApiResource;
use App\Modules\Api\Contracts\ApiResources;
use App\Modules\Api\Data\ApiCaller;
use App\Modules\Api\Data\ApiQuery;
use App\Modules\Api\Data\ApiRefusal;
use App\Modules\Api\Data\Field;
use App\Modules\Api\Data\ResourceSpec;
use App\Modules\Api\Http\Middleware\AuthenticateApiKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Every resource of the API, one way:
 *
 *   GET   /api/v1/{path}        list (page, per_page ≤ 100, sort, the resource's filters)
 *   GET   /api/v1/{path}/{id}   one record
 *   POST  /api/v1/{path}        create
 *   PATCH /api/v1/{path}/{id}   update (only the fields sent)
 *
 * Reads need "{key}:read", writes "{key}:write"; the resource does a write as
 * the key's creator and checks their permission for it.
 */
final readonly class ResourceController
{
    public const int MAX_PER_PAGE = 100;

    public function __construct(private ApiResources $resources) {}

    public function index(Request $request, string $path): JsonResponse
    {
        [$resource, $spec, $caller] = $this->resolve($request, $path, 'read', 'list');

        $rules = ['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE], 'sort' => ['sometimes', 'string', 'in:'.implode(',', $spec->sorts)]];

        foreach ($spec->filters as $filter) {
            $rules = [...$rules, ...$filter->validation()];
        }

        $input = $request->query();
        $unknown = array_diff(array_keys($input), array_keys($rules));

        if ($unknown !== []) {
            throw ValidationException::withMessages(['query' => __('api.errors.unknown_parameters', ['names' => implode(', ', $unknown)])]);
        }

        $valid = Validator::make($input, $rules)->validate();
        $query = new ApiQuery(
            filters: array_intersect_key($valid, array_flip(array_map(static fn (Field $f): string => $f->name, $spec->filters))),
            sort: is_string($valid['sort'] ?? null) ? $valid['sort'] : $spec->sorts[0],
            page: is_numeric($valid['page'] ?? null) ? (int) $valid['page'] : 1,
            perPage: is_numeric($valid['per_page'] ?? null) ? (int) $valid['per_page'] : 25,
        );

        $page = $resource->list($query, $caller);
        $last = max(1, (int) ceil($page->total / $query->perPage));
        $link = fn (int $number): string => $request->fullUrlWithQuery(['page' => $number]);

        return new JsonResponse([
            'data' => $page->items,
            'meta' => ['page' => $query->page, 'per_page' => $query->perPage, 'total' => $page->total, 'last_page' => $last],
            'links' => ['next' => $query->page < $last ? $link($query->page + 1) : null, 'prev' => $query->page > 1 ? $link($query->page - 1) : null],
        ]);
    }

    public function show(Request $request, string $path, string $id): JsonResponse
    {
        [$resource, , $caller] = $this->resolve($request, $path, 'read', 'show');
        $record = $resource->show($id, $caller);

        return $record === null ? AuthenticateApiKey::deny(404, 'not_found') : new JsonResponse(['data' => $record]);
    }

    public function store(Request $request, string $path): JsonResponse
    {
        [$resource, $spec, $caller] = $this->resolve($request, $path, 'write', 'create');

        try {
            return new JsonResponse(['data' => $resource->create($this->body($request, $spec, true), $caller)], 201);
        } catch (ApiRefusal $refusal) {
            return AuthenticateApiKey::deny($refusal->status, $refusal->error);
        }
    }

    public function update(Request $request, string $path, string $id): JsonResponse
    {
        [$resource, $spec, $caller] = $this->resolve($request, $path, 'write', 'update');

        try {
            $record = $resource->update($id, $this->body($request, $spec, false), $caller);
        } catch (ApiRefusal $refusal) {
            return AuthenticateApiKey::deny($refusal->status, $refusal->error);
        }

        return $record === null ? AuthenticateApiKey::deny(404, 'not_found') : new JsonResponse(['data' => $record]);
    }

    /**
     * The resource (offering the operation) and the caller, with the scope checked.
     *
     * @return array{0: ApiResource, 1: ResourceSpec, 2: ApiCaller}
     */
    private function resolve(Request $request, string $path, string $scope, string $operation): array
    {
        $resource = $this->resources->find($path);

        if (! $resource instanceof ApiResource) {
            abort(AuthenticateApiKey::deny(404, 'not_found'));
        }

        $spec = $resource->spec();

        if (! in_array($operation, $spec->operations, true)) {
            abort(AuthenticateApiKey::deny(405, 'not_allowed'));
        }

        $caller = $request->attributes->get(AuthenticateApiKey::CALLER);
        abort_unless($caller instanceof ApiCaller, 401);

        if (! $caller->has($spec->key.':'.$scope)) {
            abort(new JsonResponse(['error' => 'insufficient_scope', 'message' => __('api.errors.insufficient_scope', ['scope' => $spec->key.':'.$scope])], 403));
        }

        return [$resource, $spec, $caller];
    }

    /**
     * The body, checked against the writable fields (on update, only those sent). Unknown fields are refused.
     *
     * @return array<string, mixed>
     */
    private function body(Request $request, ResourceSpec $spec, bool $creating): array
    {
        $fields = $spec->writableFields();
        $input = [...$request->request->all(), ...$request->json()->all(), ...$request->allFiles()];
        $unknown = array_diff(array_keys($input), array_keys($fields));

        if ($unknown !== []) {
            throw ValidationException::withMessages(['body' => __('api.errors.unknown_fields', ['names' => implode(', ', $unknown)])]);
        }

        $rules = [];

        foreach ($fields as $field) {
            $rules = [...$rules, ...$field->validation($creating)];
        }

        $valid = [];

        foreach (Validator::make($input, $rules)->validate() as $key => $value) {
            $valid[(string) $key] = $value;
        }

        return $valid;
    }
}
