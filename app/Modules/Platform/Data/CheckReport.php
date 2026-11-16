<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/**
 * The outcome of a connection test, step by step. `labels` is the translation
 * group naming the steps (e.g. `platform.storage.steps`), so any module's test
 * renders through `<x-check-report>`.
 */
final readonly class CheckReport
{
    /** @param list<CheckStep> $steps */
    public function __construct(public array $steps, public string $labels) {}

    public function passed(): bool
    {
        return array_all($this->steps, fn (CheckStep $step): bool => $step->result !== CheckStep::FAILED);
    }

    public function label(CheckStep $step): string
    {
        return __($this->labels.'.'.$step->step);
    }

    /** @return array{labels: string, steps: list<array{step: string, result: string, detail: string|null}>} */
    public function toArray(): array
    {
        return [
            'labels' => $this->labels,
            'steps' => array_map(static fn (CheckStep $step): array => ['step' => $step->step, 'result' => $step->result, 'detail' => $step->detail], $this->steps),
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $steps = [];

        foreach ((array) ($data['steps'] ?? []) as $step) {
            if (is_array($step) && is_string($step['step'] ?? null) && is_string($step['result'] ?? null)) {
                $steps[] = new CheckStep($step['step'], $step['result'], is_string($step['detail'] ?? null) ? $step['detail'] : null);
            }
        }

        return new self($steps, is_string($data['labels'] ?? null) ? $data['labels'] : '');
    }
}
