<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Membership\Models\Prompt;
use App\Modules\Membership\Support\MembershipPages;
use App\Modules\Newsletters\Contracts\NewsletterPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A prompt's button: counted, remembered for the conversion, then on to its page. */
final class PromptController
{
    public const string SESSION = 'membership.prompt';

    public function click(Request $request, Prompt $prompt, MembershipPages $pages, ReaderPages $readers, NewsletterPages $newsletters): RedirectResponse
    {
        Prompt::query()->whereKey($prompt->id)->increment('clicks');
        $request->session()->put(self::SESSION, $prompt->id);

        return redirect()->to(match ($prompt->kind) {
            'donate' => $pages->url('donate', $prompt->locale),
            'newsletter' => $newsletters->url($prompt->locale),
            'register' => $readers->url('register', $prompt->locale),
            default => $pages->url('plans', $prompt->locale),
        });
    }
}
