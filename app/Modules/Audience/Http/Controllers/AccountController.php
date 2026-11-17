<?php

declare(strict_types=1);

namespace App\Modules\Audience\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\AccountRefused;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Audience\Support\AccountMailer;
use App\Modules\Audience\Support\ReaderLocale;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** The reader's own pages: preferences, the account's data, erasure. */
final readonly class AccountController
{
    public function __construct(private ReaderAccounts $accounts, private ReaderPages $pages, private ReaderLocale $locale) {}

    public function preferences(Request $request, Drivers $drivers, Editions $editions): Response
    {
        $locale = $this->locale->resolve($request);
        $reader = $this->reader();

        return $this->page('audience.account.preferences', 'preferences', $locale, [
            'reader' => $reader,
            'providers' => AuthController::providers($drivers),
            'connected' => $this->accounts->identities($reader->id),
            'languages' => $editions->enabled(),
        ]);
    }

    public function saveProfile(Request $request, Editions $editions): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $request->validate(['name' => ['required', 'string', 'max:120'], 'language' => ['required', Rule::in($editions->enabled())]], [], ['name' => mb_strtolower((string) __('audience.fields.name'))]);
        $this->accounts->updateProfile($this->reader()->id, $request->string('name')->value(), $request->string('language')->value());

        return $this->saved($locale);
    }

    public function savePreferences(Request $request): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $request->validate(['theme' => ['required', Rule::in(['auto', 'light', 'dark'])]]);
        $reader = $this->reader();
        $theme = $request->string('theme')->value();
        $this->accounts->updatePreferences($reader->id, in_array($theme, ['light', 'dark'], true) ? $theme : 'auto', $request->boolean('large_text'));

        if ($request->boolean('history') !== $reader->historyEnabled) {
            $this->accounts->setHistory($reader->id, $request->boolean('history'));
        }

        return $this->saved($locale);
    }

    public function changeEmail(Request $request, AccountMailer $mailer): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $request->validate(['email' => ['required', 'email:rfc', 'max:190'], 'current_password' => ['nullable', 'string', 'max:200']], [], ['email' => mb_strtolower((string) __('audience.fields.email'))]);
        $before = $this->reader();

        try {
            $reader = $this->accounts->changeEmail($before->id, $request->filled('current_password') ? $request->string('current_password')->value() : null, $request->string('email')->value());
        } catch (AccountRefused $refused) {
            return back()->withErrors([$refused->reason === 'password' ? 'current_password' : 'email' => __('audience.errors.'.$refused->reason)]);
        }

        if ($reader->email !== $before->email) {
            $mailer->verification($reader);
        }

        return redirect()->to($this->pages->url('preferences', $locale))->with('reader_status', __('audience.email_changed', ['email' => $reader->email]));
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $request->validate(['current_password' => ['nullable', 'string', 'max:200'], 'password' => ['required', 'string', 'max:200', 'confirmed', Password::min(10)]], [], ['password' => mb_strtolower((string) __('audience.fields.new_password'))]);

        try {
            $this->accounts->changePassword($this->reader()->id, $request->filled('current_password') ? $request->string('current_password')->value() : null, $request->string('password')->value());
        } catch (AccountRefused) {
            return back()->withErrors(['current_password' => __('audience.errors.password')]);
        }

        return redirect()->to($this->pages->url('preferences', $locale))->with('reader_status', __('audience.password_changed'));
    }

    public function data(Request $request): Response
    {
        $locale = $this->locale->resolve($request);

        return $this->page('audience.account.data', 'data', $locale, ['reader' => $this->reader()]);
    }

    /** Everything the account holds, as a file (GDPR Art. 15, 20). */
    public function export(Request $request): JsonResponse
    {
        $this->locale->resolve($request);
        $reader = $this->reader();

        return response()->json($this->accounts->export($reader->id), 200, [
            'Content-Disposition' => 'attachment; filename="account-'.$reader->id.'.json"',
            'Cache-Control' => 'no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Erasure (GDPR Art. 17), at once; the password confirms it when the account has one. */
    public function destroy(Request $request): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $request->validate(['current_password' => ['nullable', 'string', 'max:200'], 'confirm' => ['accepted']], [], ['confirm' => mb_strtolower((string) __('audience.data.confirm_label'))]);
        $reader = $this->reader();

        try {
            $this->accounts->delete($reader->id, $request->filled('current_password') ? $request->string('current_password')->value() : null);
        } catch (AccountRefused) {
            return back()->withErrors(['current_password' => __('audience.errors.password')]);
        }

        $this->accounts->signOut();
        $request->session()->migrate(true);
        $request->session()->regenerateToken();

        return redirect()->to(url($this->pages->url('login', $locale)))->with('reader_status', __('audience.deleted'));
    }

    private function reader(): ReaderView
    {
        $reader = $this->accounts->current();
        abort_unless($reader instanceof ReaderView, 403);

        return $reader;
    }

    private function saved(string $locale): RedirectResponse
    {
        return redirect()->to($this->pages->url('preferences', $locale))->with('reader_status', __('audience.saved'));
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, string $section, string $locale, array $data = []): Response
    {
        return response()->view($view, ['locale' => $locale, 'pages' => $this->pages, 'section' => $section, 'title' => __('audience.nav.'.$section), ...$data])->header('Cache-Control', 'no-store');
    }
}
