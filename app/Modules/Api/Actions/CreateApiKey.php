<?php

declare(strict_types=1);

namespace App\Modules\Api\Actions;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * A new API key acting as $user, with the scopes chosen. The plain key is
 * returned once and never stored (only its hash is).
 */
final readonly class CreateApiKey
{
    /**
     * @param  list<string>  $scopes
     * @return array{id: int, plain: string}
     */
    public function handle(User $user, string $name, array $scopes, ?CarbonImmutable $expiresAt): array
    {
        $token = $user->createToken($name, array_values(array_unique($scopes)), $expiresAt);

        activity('api')->causedBy($user)->performedOn($token->accessToken)->withProperties(['scopes' => $scopes])->log('api_key_created');

        $id = $token->accessToken->getKey();

        return ['id' => is_numeric($id) ? (int) $id : 0, 'plain' => $token->plainTextToken];
    }
}
