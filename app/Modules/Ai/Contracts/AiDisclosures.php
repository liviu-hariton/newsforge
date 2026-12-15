<?php

declare(strict_types=1);

namespace App\Modules\Ai\Contracts;

use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiAssist;

/**
 * AI Act Art. 50(4) records: for each field AI helped write, the feature, provider and model, and the person who
 * reviewed it and kept it. A suggestion carries a token; the field is recorded when someone saves it with that token.
 * Reviewed text is the newsroom's own (editorial responsibility); text published without review would carry the
 * EU label.
 */
interface AiDisclosures
{
    /**
     * A token for the suggestions of one answer, valid for a day (or $validSeconds), for these fields of this record only.
     *
     * @param  list<string>  $fields
     */
    public function token(string $feature, string $subjectType, int $subjectId, array $fields, AiAnswer $answer, int $userId, ?int $validSeconds = null): string;

    /**
     * Records the fields saved with a valid token, as reviewed by $reviewerId. Invalid, expired or foreign tokens
     * are ignored.
     *
     * @param  array<string, string>  $tokens  field => token
     * @return list<string> the fields recorded
     */
    public function record(string $subjectType, int $subjectId, array $tokens, int $reviewerId): array;

    /**
     * The latest record of each field AI helped write.
     *
     * @return array<string, AiAssist> field => record
     */
    public function for(string $subjectType, int $subjectId): array;
}
