<?php

declare(strict_types=1);

namespace App\Modules\Api\Data;

/**
 * One page of a list, as asked: the filters (validated against the
 * resource's), the sort (one of the resource's) and the page.
 */
final readonly class ApiQuery
{
    /** @param  array<string, mixed>  $filters */
    public function __construct(
        public array $filters,
        public string $sort,
        public int $page,
        public int $perPage,
    ) {}

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    /**
     * The sort's column and direction ("-published_at" => published_at, desc).
     *
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    public function order(): array
    {
        return [ltrim($this->sort, '-'), str_starts_with($this->sort, '-') ? 'desc' : 'asc'];
    }

    public function filter(string $name): mixed
    {
        return $this->filters[$name] ?? null;
    }
}
