<?php

declare(strict_types=1);

namespace App\Modules\Api\Contracts;

use App\Modules\Api\Data\ApiCaller;
use App\Modules\Api\Data\ApiPage;
use App\Modules\Api\Data\ApiQuery;
use App\Modules\Api\Data\ApiRefusal;
use App\Modules\Api\Data\ResourceSpec;

/**
 * One resource of the REST API (/api/v1/{path}), owned by the module whose
 * records it serves and described once by spec(): its fields, filters and
 * operations drive the validation, the OpenAPI document and the Postman
 * collection, so none of them can drift from what the API does. Records go
 * out as plain arrays with exactly the fields the spec lists.
 *
 * Only operations named in the spec are ever called. A write is done as the
 * key's creator: the resource checks their permission for it and throws an
 * ApiRefusal when the record cannot be written now.
 */
interface ApiResource
{
    public function spec(): ResourceSpec;

    public function list(ApiQuery $query, ApiCaller $caller): ApiPage;

    /** @return array<string, mixed>|null null when there is no such record (or not for this caller) */
    public function show(string $id, ApiCaller $caller): ?array;

    /**
     * @param  array<string, mixed>  $data  validated against the writable fields
     * @return array<string, mixed>
     *
     * @throws ApiRefusal
     */
    public function create(array $data, ApiCaller $caller): array;

    /**
     * @param  array<string, mixed>  $data  validated, only the fields sent
     * @return array<string, mixed>|null null when there is no such record
     *
     * @throws ApiRefusal
     */
    public function update(string $id, array $data, ApiCaller $caller): ?array;
}
