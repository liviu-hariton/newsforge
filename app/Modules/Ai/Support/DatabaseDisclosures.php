<?php

declare(strict_types=1);

namespace App\Modules\Ai\Support;

use App\Modules\Ai\Contracts\AiDisclosures;
use App\Modules\Ai\Contracts\AiFeatures;
use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiAssist;
use App\Modules\Ai\Data\AiFeatureDefinition;
use App\Modules\Ai\Models\AiAssistRecord;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Art. 50 records in ai_assists. A token is the encrypted answer's metadata (feature, provider, model), the record and
 * fields it may be used for, and when it was made; it cannot be forged or moved to another record.
 */
final readonly class DatabaseDisclosures implements AiDisclosures
{
    /** How long a suggestion can be kept before it is saved, unless its token says otherwise. */
    public const int VALID_SECONDS = 86_400;

    public function __construct(private AiFeatures $features) {}

    public function token(string $feature, string $subjectType, int $subjectId, array $fields, AiAnswer $answer, int $userId, ?int $validSeconds = null): string
    {
        return Crypt::encryptString((string) json_encode([
            'feature' => $feature, 'subject' => $subjectType.':'.$subjectId, 'fields' => array_values($fields),
            'provider' => $answer->provider, 'model' => $answer->model, 'user' => $userId, 'at' => now()->getTimestamp(),
            'until' => now()->getTimestamp() + ($validSeconds ?? self::VALID_SECONDS),
        ]));
    }

    public function record(string $subjectType, int $subjectId, array $tokens, int $reviewerId): array
    {
        $recorded = [];

        foreach ($tokens as $field => $token) {
            $claims = $this->claims($token);

            if ($claims === null || $claims['subject'] !== $subjectType.':'.$subjectId || ! in_array($field, $claims['fields'], true)
                || now()->getTimestamp() > $claims['until'] || ! $this->features->find($claims['feature']) instanceof AiFeatureDefinition) {
                continue;
            }

            AiAssistRecord::query()->create([
                'subject_type' => $subjectType, 'subject_id' => $subjectId, 'field' => mb_substr($field, 0, 64), 'feature' => $claims['feature'],
                'provider' => mb_substr($claims['provider'], 0, 48), 'model' => mb_substr($claims['model'], 0, 120), 'reviewed_by' => $reviewerId,
            ]);
            $recorded[] = $field;
        }

        return $recorded;
    }

    public function for(string $subjectType, int $subjectId): array
    {
        $records = AiAssistRecord::query()->with('reviewer:id,name')->where('subject_type', $subjectType)->where('subject_id', $subjectId)->orderBy('id')->get();
        $latest = [];

        foreach ($records as $record) {
            $feature = $this->features->find($record->feature);
            $latest[$record->field] = new AiAssist(
                $record->field, $record->feature, $feature instanceof AiFeatureDefinition ? $feature->label() : $record->feature,
                $record->provider, $record->model, $record->reviewed_by, $record->reviewer?->name, $record->created_at,
            );
        }

        return $latest;
    }

    /** @return array{feature: string, subject: string, fields: list<string>, provider: string, model: string, at: int, until: int}|null */
    private function claims(string $token): ?array
    {
        try {
            $claims = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }

        if (! is_array($claims) || ! is_string($claims['feature'] ?? null) || ! is_string($claims['subject'] ?? null) || ! is_array($claims['fields'] ?? null)
            || ! is_string($claims['provider'] ?? null) || ! is_string($claims['model'] ?? null) || ! is_int($claims['at'] ?? null)) {
            return null;
        }

        return [
            'feature' => $claims['feature'], 'subject' => $claims['subject'], 'fields' => array_values(array_filter($claims['fields'], is_string(...))),
            'provider' => $claims['provider'], 'model' => $claims['model'], 'at' => $claims['at'],
            // Tokens made before tokens carried their own end are valid for a day.
            'until' => is_int($claims['until'] ?? null) ? $claims['until'] : $claims['at'] + self::VALID_SECONDS,
        ];
    }
}
