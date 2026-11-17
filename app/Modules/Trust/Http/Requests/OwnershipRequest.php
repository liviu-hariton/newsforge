<?php

declare(strict_types=1);

namespace App\Modules\Trust\Http\Requests;

use App\Modules\Trust\Models\Funding;
use App\Modules\Trust\Models\Owner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The whole disclosure in one form: three lists of owners and one of yearly
 * public advertising income. Empty rows are dropped before validation.
 */
final class OwnershipRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $year = (int) now()->format('Y');

        return [
            'owners' => ['array', 'max:200'],
            'owners.*.kind' => ['required', Rule::in(Owner::KINDS)],
            'owners.*.name' => ['required', 'string', 'max:200'],
            'owners.*.entity' => ['required', Rule::in(Owner::ENTITIES)],
            'owners.*.country' => ['nullable', 'string', 'size:2', 'alpha'],
            'owners.*.share' => ['nullable', 'numeric', 'between:0,100'],
            'owners.*.through' => ['nullable', 'string', 'max:200'],
            'owners.*.note' => ['nullable', 'string', 'max:300'],
            'funding' => ['array', 'max:200'],
            'funding.*.year' => ['required', 'integer', 'between:2000,'.$year],
            'funding.*.source' => ['required', Rule::in(Funding::SOURCES)],
            'funding.*.payer' => ['nullable', 'string', 'max:200'],
            'funding.*.amount' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'funding.*.currency' => ['required', 'string', 'size:3', 'alpha'],
            'registration_number' => ['nullable', 'string', 'max:64'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'registry_url' => ['nullable', 'url:https,http', 'max:500'],
            'reviewed_on' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $attributes = [];

        foreach (['name', 'entity', 'country', 'share', 'through', 'note'] as $field) {
            $attributes['owners.*.'.$field] = $this->label('trust.ownership.fields.'.$field);
        }

        foreach (['year', 'source', 'payer', 'amount', 'currency'] as $field) {
            $attributes['funding.*.'.$field] = $this->label('trust.ownership.fields.'.$field);
        }

        return $attributes;
    }

    protected function prepareForValidation(): void
    {
        $rows = static fn (mixed $list, array $fields): array => array_values(array_filter(
            is_array($list) ? $list : [],
            static fn (mixed $row): bool => is_array($row) && array_any($fields, static fn (mixed $field): bool => is_string($field) && is_string($row[$field] ?? null) && trim($row[$field]) !== ''),
        ));

        $this->merge([
            'owners' => array_map(static function (mixed $row): mixed {
                if (is_array($row) && is_string($row['country'] ?? null)) {
                    $row['country'] = mb_strtoupper(trim($row['country']));
                }

                return $row;
            }, $rows($this->input('owners'), ['name'])),
            'funding' => array_map(static function (mixed $row): mixed {
                if (is_array($row) && is_string($row['amount'] ?? null)) {
                    // Romanian or English decimals: "12.345,67" and "12,345.67" both mean the same.
                    $amount = str_replace([' ', "\u{00A0}"], '', $row['amount']);
                    $amount = preg_match('/,\d{1,2}$/', $amount) === 1 ? str_replace(['.', ','], ['', '.'], $amount) : str_replace(',', '', $amount);
                    $row['amount'] = $amount;
                }

                if (is_array($row) && is_string($row['currency'] ?? null)) {
                    $row['currency'] = mb_strtoupper(trim($row['currency']));
                }

                return $row;
            }, $rows($this->input('funding'), ['amount', 'payer'])),
        ]);
    }

    private function label(string $key): string
    {
        $label = __($key);

        return mb_strtolower(is_string($label) ? $label : $key);
    }
}
