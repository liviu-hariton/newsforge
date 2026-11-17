<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Http\Controllers;

use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Editorial\Support\Locks;
use App\Modules\Editorial\Support\Workflows;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The story editor's heartbeat, take-over and release (JSON; the page polls and listens on Reverb). */
final class LockController
{
    public function beat(Request $request, Locks $locks, Stories $stories, int $story): JsonResponse
    {
        $user = $this->user($request);
        $this->authorize($user, $story);
        $editing = $request->boolean('editing') && $stories->canEdit($user, $story);

        return response()->json($locks->beat($story, $user, $editing) + ['me' => $user->id]);
    }

    public function takeOver(Request $request, Locks $locks, Stories $stories, int $story): JsonResponse
    {
        $user = $this->user($request);
        abort_unless($stories->canEdit($user, $story), 403);
        $locks->takeOver($story, $user);

        return response()->json($locks->beat($story, $user, true) + ['me' => $user->id]);
    }

    public function release(Request $request, Locks $locks, int $story): Response
    {
        $locks->release($story, $this->user($request));

        return response()->noContent();
    }

    private function authorize(User $user, int $story): void
    {
        $workflows = resolve(Workflows::class);
        abort_unless($workflows->canWork($user, $workflows->state($story, $user)), 403);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
