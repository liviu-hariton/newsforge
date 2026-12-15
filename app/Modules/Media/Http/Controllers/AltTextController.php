<?php

declare(strict_types=1);

namespace App\Modules\Media\Http\Controllers;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Ai\Data\AiUnavailable;
use App\Modules\Media\Actions\SuggestAltText;
use App\Modules\Media\Models\MediaItem;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The media page's "Suggest alt text" button: proposals per edition, kept only when someone picks and saves them. */
final readonly class AltTextController
{
    public function __invoke(Request $request, SuggestAltText $suggest, Editions $editions, MediaItem $item): JsonResponse
    {
        $user = $request->user();
        // Whoever may change the image: people who manage the library, and its uploader.
        abort_unless($user instanceof User && ($user->can(Permission::MediaManage->value) || $item->uploaded_by === $user->id), 403);

        try {
            return new JsonResponse($suggest->handle($item, $editions->enabled(), $user));
        } catch (AiUnavailable $unavailable) {
            $message = $unavailable->reason === 'image' ? __('media.alt_ai.no_image') : $unavailable->getMessage();

            return new JsonResponse(['message' => $message, 'reason' => $unavailable->reason], 422);
        }
    }
}
