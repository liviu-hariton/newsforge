<?php

declare(strict_types=1);

namespace App\Modules\Api\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Api\Actions\CreateApiKey;
use App\Modules\Api\Contracts\ApiResources;
use App\Modules\Api\Models\WebhookEndpoint;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Settings → API and webhooks: every key of the newsroom (whoever made it),
 * with its scopes, owner and last use; new keys; revoking. A key's plain
 * value is shown once, right after it is made.
 */
final readonly class KeyController
{
    public function __construct(private ApiResources $resources) {}

    public function index(): View
    {
        $keys = PersonalAccessToken::query()->where('tokenable_type', (new User)->getMorphClass())->with('tokenable')->latest('id')->get();

        return view('api.admin.index', [
            'keys' => $keys,
            'webhooks' => WebhookEndpoint::query()->latest('id')->get(),
            'scopeCount' => count($this->resources->scopes()),
        ]);
    }

    public function create(): View
    {
        $groups = [];

        foreach ($this->resources->all() as $resource) {
            $spec = $resource->spec();
            $groups[$spec->key] = array_values(array_filter($this->resources->scopes(), static fn (string $scope): bool => str_starts_with($scope, $spec->key.':')));
        }

        return view('api.admin.key', ['groups' => $groups]);
    }

    public function store(Request $request, CreateApiKey $create): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['string', Rule::in($this->resources->scopes())],
            'expires' => ['required', Rule::in(['never', '30', '90', '365'])],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $expires = $request->string('expires')->value();
        $name = $request->string('name')->trim()->value();
        $scopes = array_values(array_filter((array) $request->input('scopes', []), is_string(...)));
        $key = $create->handle($user, $name, $scopes, $expires === 'never' ? null : CarbonImmutable::now()->addDays((int) $expires));

        return to_route('admin.api.index')->with('api_key', ['name' => $name, 'plain' => $key['plain']]);
    }

    public function destroy(Request $request, int $key): RedirectResponse
    {
        $token = PersonalAccessToken::query()->findOrFail($key);
        activity('api')->causedBy($request->user())->withProperties(['key' => $token->name])->log('api_key_revoked');
        $token->delete();

        return to_route('admin.api.index')->with('status', __('api.admin.keys.revoked', ['name' => $token->name]));
    }
}
