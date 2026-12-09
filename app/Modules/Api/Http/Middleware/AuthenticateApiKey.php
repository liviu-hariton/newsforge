<?php

declare(strict_types=1);

namespace App\Modules\Api\Http\Middleware;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Api\Data\ApiCaller;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer API keys (Sanctum personal access tokens of a staff account). A key
 * answers while it has not expired and while the person who created it may
 * still manage API keys: once they lose that right, or their account goes,
 * so does every key they made. The resource checks the scope.
 */
final class AuthenticateApiKey
{
    public const string CALLER = 'api_caller';

    public function handle(Request $request, Closure $next): Response
    {
        // JSON for everything downstream (validation errors, 404s…).
        $request->headers->set('Accept', 'application/json');

        $token = PersonalAccessToken::findToken((string) $request->bearerToken());

        if (! $token instanceof PersonalAccessToken || ! $token->tokenable instanceof User) {
            return self::deny(401, 'invalid_key');
        }

        if ($token->expires_at !== null && $token->expires_at->isPast()) {
            return self::deny(401, 'key_expired');
        }

        $user = $token->tokenable;

        if (! $user->can(Permission::ApiManage->value)) {
            return self::deny(403, 'key_owner_inactive');
        }

        // At most one write a minute for "last used".
        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        $id = $token->getKey();
        $request->attributes->set(self::CALLER, new ApiCaller($user, array_values(array_filter((array) $token->abilities, is_string(...))), is_numeric($id) ? (int) $id : 0));

        $response = $next($request);

        return $response instanceof Response ? $response : new JsonResponse(null, 500);
    }

    public static function deny(int $status, string $error): JsonResponse
    {
        return new JsonResponse(['error' => $error, 'message' => __('api.errors.'.$error)], $status);
    }
}
