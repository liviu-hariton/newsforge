<?php

declare(strict_types=1);

namespace App\Modules\Tips\Http\Controllers;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Tips\Actions\ReceiveTip;
use App\Modules\Tips\Contracts\TipPage;
use App\Modules\Tips\Settings\TipSettings;
use App\Modules\Tips\Support\FormToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;

/**
 * The confidential tip page (PLAN › Tips and contacts). It runs outside the
 * web middleware: no session, no cookie, nothing that records the sender's
 * address or browser. Errors are shown on the page itself; a sent tip ends
 * on a thank-you view.
 */
final class TipFormController
{
    public const int MAX_FILES = 3;

    public const int MAX_KB = 10240;

    /** Attachment bytes stored per hour, for the whole site: a flood cannot fill the disk. */
    public const int HOURLY_BYTES = 300 * 1024 * 1024;

    public function show(Request $request, Editions $editions, TipPage $page, TipSettings $settings, ?string $edition = null): Response
    {
        abort_unless($settings->enabled, 404);
        $locale = $this->locale($editions, $edition);

        return $this->page($locale, $page, $settings, new MessageBag, [], $request->query('sent') === '1');
    }

    public function store(Request $request, Editions $editions, TipPage $page, TipSettings $settings, ReceiveTip $receive, ?string $edition = null): Response|RedirectResponse
    {
        abort_unless($settings->enabled, 404);
        $locale = $this->locale($editions, $edition);

        // A filled honeypot is a bot: it is told the tip was sent, and nothing is kept.
        if ($request->filled('website')) {
            return redirect()->to($page->url($locale).'?sent=1', 303);
        }

        // Only tips sent from the form, a few seconds after it was shown (no cookie, nothing about the sender).
        if (! FormToken::valid($request->string('t')->value() ?: null)) {
            return $this->page($locale, $page, $settings, new MessageBag(['message' => __('tips.public.expired')]), self::old($request), false, 422);
        }

        // A limit for the whole site, not per address: no address is ever stored, not even for a minute.
        if (RateLimiter::tooManyAttempts('tips:site', 30)) {
            return $this->page($locale, $page, $settings, new MessageBag(['message' => __('tips.public.busy')]), $this->old($request), false, 429);
        }

        $validator = Validator::make($request->all(), [
            'message' => ['required', 'string', 'min:10', 'max:20000'],
            'name' => ['nullable', 'string', 'max:200'],
            'contact' => ['nullable', 'string', 'max:500'],
            'files' => ['array', 'max:'.self::MAX_FILES],
            'files.*' => ['file', 'max:'.self::MAX_KB],
        ], [], ['message' => mb_strtolower((string) __('tips.public.message')), 'files.*' => mb_strtolower((string) __('tips.public.files'))]);

        if ($validator->fails()) {
            return $this->page($locale, $page, $settings, $validator->errors(), $this->old($request), false, 422);
        }

        $files = array_values(array_filter((array) $request->file('files', []), static fn (mixed $file): bool => $file instanceof UploadedFile));
        $bytes = array_sum(array_map(static fn (UploadedFile $file): int => (int) $file->getSize(), $files));

        // Each form token works once (only its hash is remembered, for a day).
        if (! Cache::add('tips:used:'.hash('sha256', $request->string('t')->value()), true, FormToken::MAX_SECONDS)) {
            return $this->page($locale, $page, $settings, new MessageBag(['message' => __('tips.public.expired')]), self::old($request), false, 422);
        }

        // Counted first, checked after: two tips at the same moment cannot both slip under a limit.
        if (RateLimiter::hit('tips:site', 60) > 30) {
            return $this->page($locale, $page, $settings, new MessageBag(['message' => __('tips.public.busy')]), self::old($request), false, 429);
        }

        if ($bytes > 0 && RateLimiter::increment('tips:bytes', 3600, $bytes) > self::HOURLY_BYTES) {
            RateLimiter::decrement('tips:bytes', 3600, $bytes);

            return $this->page($locale, $page, $settings, new MessageBag(['files' => __('tips.public.busy_files')]), self::old($request), false, 429);
        }

        $receive->handle($request->string('message')->value(), $request->filled('name') ? $request->string('name')->value() : null, $request->filled('contact') ? $request->string('contact')->value() : null, $locale, $files);

        return redirect()->to($page->url($locale).'?sent=1', 303);
    }

    /** @param array<string, mixed> $old */
    private function page(string $locale, TipPage $page, TipSettings $settings, MessageBag $errors, array $old, bool $sent, int $status = 200): Response
    {
        app()->setLocale($locale);

        return response()->view('tips.form', [
            'locale' => $locale,
            'action' => $page->url($locale),
            'settings' => $settings,
            'tipErrors' => $errors,
            'old' => $old,
            'sent' => $sent,
            'maxFiles' => self::MAX_FILES,
            'maxMb' => self::MAX_KB / 1024,
            'token' => FormToken::issue(),
        ], $status)->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    /** @return array<string, string> what the sender typed, to put back in the form */
    private function old(Request $request): array
    {
        $old = [];

        foreach (['message', 'name', 'contact'] as $field) {
            $old[$field] = $request->string($field)->value();
        }

        return $old;
    }

    private function locale(Editions $editions, ?string $edition): string
    {
        if ($edition === null) {
            return $editions->default();
        }

        abort_unless($editions->isEnabled($edition) && $edition !== $editions->default(), 404);

        return $edition;
    }
}
