<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $reader_id
 * @property string $locale
 * @property string $title
 * @property string $description
 * @property string|null $place
 * @property CarbonImmutable|null $taken_on
 * @property string|null $credit_name null: credited as "a reader"
 * @property string $licence
 * @property CarbonImmutable $rights_confirmed_at
 * @property bool|null $people_consent whether recognisable people agreed (null: no people)
 * @property string $status new|accepted|rejected
 * @property string|null $review_note shown to the reader
 * @property int|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property CarbonImmutable $created_at
 * @property-read Collection<int, SubmissionFile> $files
 */
#[Unguarded]
final class Submission extends Model
{
    /** The licence text readers agree to; a new wording gets a new version. */
    public const string LICENCE = 'news-nonexclusive-2026-12';

    public const array STATUSES = ['new', 'accepted', 'rejected'];

    /** @return HasMany<SubmissionFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class);
    }

    public function credit(string $locale): string
    {
        return $this->credit_name !== null
            ? (string) __('submissions.credit_named', ['name' => $this->credit_name], $locale)
            : (string) __('submissions.credit_reader', [], $locale);
    }

    protected function casts(): array
    {
        return [
            'taken_on' => 'immutable_date',
            'rights_confirmed_at' => 'immutable_datetime',
            'people_consent' => 'boolean',
            'reviewed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
