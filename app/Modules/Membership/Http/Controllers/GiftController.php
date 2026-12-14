<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Membership\Contracts\GiftLinks;
use Illuminate\Http\RedirectResponse;

/** A member asks for a gift link to the story they are reading; it comes back on the story page, ready to copy. */
final readonly class GiftController
{
    public function __construct(private ReaderAccounts $readers, private GiftLinks $gifts, private Articles $articles) {}

    public function store(int $article): RedirectResponse
    {
        $reader = $this->readers->current();
        abort_unless($reader instanceof ReaderView, 403);

        $story = $this->articles->find($article);
        abort_unless($story instanceof ArticleSummary, 404);

        $token = $this->gifts->give($reader->id, $story->id);

        return redirect()->to($story->url.'#gift')->with('gift', ['article' => $story->id, 'token' => $token]);
    }
}
