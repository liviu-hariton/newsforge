<?php

declare(strict_types=1);

namespace App\Modules\Api\Http\Controllers;

use App\Modules\Api\Docs\Reference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The API's reference, in the edition's language asked for (?lang=ro), else the default one. */
final readonly class ReferenceController
{
    public function __construct(private Reference $reference) {}

    public function openApi(Request $request): JsonResponse
    {
        return $this->json($request, fn (): array => $this->reference->openApi(), 'openapi.json');
    }

    public function postman(Request $request): JsonResponse
    {
        return $this->json($request, fn (): array => $this->reference->postman(), 'newsforge.postman_collection.json');
    }

    /** @param  callable(): array<string, mixed>  $build */
    private function json(Request $request, callable $build, string $name): JsonResponse
    {
        $lang = $request->query('lang');

        if (is_string($lang) && in_array($lang, config()->array('newsforge.editions.locales'), true)) {
            app()->setLocale($lang);
        }

        return new JsonResponse($build(), 200, [
            'Content-Disposition' => 'inline; filename="'.$name.'"',
            'Cache-Control' => 'public, max-age=300',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
