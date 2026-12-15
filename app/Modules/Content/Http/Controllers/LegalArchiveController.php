<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Models\User;
use App\Modules\Content\Actions\LiftTakedown;
use App\Modules\Content\Actions\TakeDownArticle;
use App\Modules\Content\Body\Renderer;
use App\Modules\Content\Data\TakedownReason;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\LegalTakedown;
use App\Modules\Content\Support\ArticleRules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The legal archive (legal.manage): stories taken down for a legal reason,
 * each with the frozen copy of what readers saw; taking a story down from
 * the editor, and lifting a takedown.
 */
final readonly class LegalArchiveController
{
    public function index(): View
    {
        return view('content.legal.index', [
            'takedowns' => LegalTakedown::query()->with(['taker:id,name', 'lifter:id,name'])->latest('id')->paginate(30),
        ]);
    }

    public function show(LegalTakedown $takedown, Renderer $renderer): View
    {
        $snapshot = $takedown->snapshot;
        $body = is_array($snapshot['body'] ?? null) ? $snapshot['body'] : null;

        return view('content.legal.show', [
            'takedown' => $takedown->load(['taker:id,name', 'lifter:id,name']),
            'snapshot' => $snapshot,
            'html' => $renderer->html($body, is_string($snapshot['locale'] ?? null) ? $snapshot['locale'] : config()->string('app.locale')),
        ]);
    }

    public function store(Request $request, TakeDownArticle $takeDown, Article $article): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ArticleRules::canTakeDown($user, $article), 403);
        $request->validateWithBag('takedown', [
            'reason' => ['required', Rule::enum(TakedownReason::class)],
            'reference' => ['nullable', 'string', 'max:200'],
            'note' => ['required', 'string', 'min:10', 'max:5000'],
            'public_notice' => ['boolean'],
        ]);

        $takedown = $takeDown->handle(
            $article,
            TakedownReason::from($request->string('reason')->value()),
            $request->filled('reference') ? $request->string('reference')->trim()->value() : null,
            $request->string('note')->trim()->value(),
            $request->boolean('public_notice'),
            $user,
        );

        return to_route('admin.content.legal.show', $takedown)->with('status', __('content.takedown.done'));
    }

    public function lift(Request $request, LiftTakedown $lift, LegalTakedown $takedown): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $takedown->isActive(), 403);
        $request->validate(['lift_note' => ['required', 'string', 'min:10', 'max:5000']]);
        $lift->handle($takedown, $request->string('lift_note')->trim()->value(), $user);

        return to_route('admin.content.legal.show', $takedown)->with('status', __('content.takedown.lifted'));
    }
}
