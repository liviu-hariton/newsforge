<?php

declare(strict_types=1);

use App\Modules\Audience\Contracts\ReaderLists;
use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\Audience\Models\Reader;
use App\Modules\Audience\Notifications\AccountLink;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;

/*
| Reader accounts (PLAN › Readers): their own guard, never staff; password,
| e-mail link and outside accounts; confirmation, reset, preferences, export
| and erasure.
*/

/** The link in the last account e-mail of a kind sent to an address. */
function accountLink(string $email, string $kind): string
{
    $url = null;
    Notification::assertSentOnDemand(AccountLink::class, static function (AccountLink $notification, array $channels, AnonymousNotifiable $notifiable) use ($email, $kind, &$url): bool {
        if ($notification->kind === $kind && ($notifiable->routes['mail'] ?? null) === $email) {
            $url = $notification->url;

            return true;
        }

        return false;
    });

    return (string) $url;
}

it('opens an account with a password, confirms the address, and keeps readers out of the admin', function (): void {
    Notification::fake();

    $this->post('/cont/inregistrare', ['name' => 'Ana Vasile', 'email' => 'Ana@Example.ro', 'password' => 'o-parola-lunga', 'terms' => '1'])->assertRedirect('/cont');
    $reader = Reader::query()->sole();

    expect($reader->email)->toBe('ana@example.ro')->and($reader->email_verified_at)->toBeNull();
    $this->get('/cont')->assertOk()->assertSee('Lista de citit')->assertSee('nu e confirmată');

    $this->get(accountLink('ana@example.ro', 'verify'))->assertRedirect('/cont');
    expect($reader->refresh()->email_verified_at)->not->toBeNull();

    // A reader session is not a staff session.
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('refuses a registration without the terms or with a taken address', function (): void {
    Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga']);

    $this->post('/cont/inregistrare', ['name' => 'Ana', 'email' => 'nou@example.ro', 'password' => 'o-parola-lunga'])->assertSessionHasErrors('terms');
    $this->post('/cont/inregistrare', ['name' => 'Ana', 'email' => 'ana@example.ro', 'password' => 'o-parola-lunga', 'terms' => '1'])->assertSessionHasErrors('email');
    expect(Reader::query()->count())->toBe(1);
});

it('signs in with a password, the same answer for a wrong address or password', function (): void {
    Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga']);
    $story = publishedArticle(['headline' => 'Apele cresc la Sulina']);

    $wrongPassword = $this->post('/cont/intrare', ['email' => 'ana@example.ro', 'password' => 'greșită-greșită'])->assertSessionHasErrors('email');
    $wrongAddress = $this->post('/cont/intrare', ['email' => 'nimeni@example.ro', 'password' => 'greșită-greșită'])->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toBe(__('audience.errors.credentials'));

    $this->post('/cont/intrare', ['email' => 'ana@example.ro', 'password' => 'o-parola-lunga'])->assertRedirect('/cont');
    $this->get('/'.$story->slug)->assertSee('Contul meu');
    $this->post('/cont/iesire')->assertRedirect();
    $this->get('/cont')->assertRedirect('/cont/intrare');
});

it('signs in with an e-mail link, once, and opens an account for a new address', function (): void {
    Notification::fake();

    $this->post('/cont/link', ['email' => 'nou@example.ro'])->assertSessionHas('reader_status');
    $link = accountLink('nou@example.ro', 'link');

    expect($link)->not->toContain('nou@example.ro');
    $this->get($link)->assertRedirect('/cont');
    $reader = Reader::query()->sole();
    expect($reader->email)->toBe('nou@example.ro')->and($reader->email_verified_at)->not->toBeNull()->and($reader->password)->toBeNull();

    $this->post('/cont/iesire');
    $this->get($link)->assertRedirect('/cont/intrare');
    $this->get('/cont')->assertRedirect('/cont/intrare');
});

it('sends a new password link only to accounts, and the link sets the password', function (): void {
    Notification::fake();
    Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga']);

    $this->post('/cont/parola-uitata', ['email' => 'nimeni@example.ro'])->assertSessionHas('reader_status');
    $this->post('/cont/parola-uitata', ['email' => 'ana@example.ro'])->assertSessionHas('reader_status');
    Notification::assertSentOnDemandTimes(AccountLink::class, 1);

    $link = accountLink('ana@example.ro', 'reset');
    $token = (string) preg_replace('#.*/cont/parola-noua/([^?]+).*#', '$1', $link);
    $this->get($link)->assertOk()->assertSee('Alege o parolă nouă');
    $this->post('/cont/parola-noua', ['token' => $token, 'email' => 'ana@example.ro', 'password' => 'alta-parola-lunga'])->assertRedirect('/cont/intrare');
    $this->post('/cont/intrare', ['email' => 'ana@example.ro', 'password' => 'alta-parola-lunga'])->assertRedirect('/cont');
});

it('signs in with Google, opens an account for a new address, and never takes over an existing one', function (): void {
    Integration::query()->create(['family' => DriverFamily::SignIn, 'driver' => 'google', 'is_enabled' => true, 'credentials' => ['client_id' => 'id', 'client_secret' => 'secret']]);
    Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga']);

    $this->get('/cont/intrare')->assertSee('Continuă cu Google');

    Socialite::fake('google', new SocialUser()->map(['id' => 'g-1', 'name' => 'Ana', 'email' => 'ana@example.ro']));
    $this->get('/account/connect/google/callback')->assertRedirect('/cont/intrare');
    expect(DB::table('reader_identities')->count())->toBe(0);

    Socialite::fake('google', new SocialUser()->map(['id' => 'g-2', 'name' => 'Radu Ionescu', 'email' => 'radu@example.ro']));
    $this->get('/account/connect/google/callback')->assertRedirect('/cont');
    expect(Reader::query()->where('email', 'radu@example.ro')->value('name'))->toBe('Radu Ionescu');

    $this->post('/cont/iesire');
    $this->get('/account/connect/google/callback')->assertRedirect('/cont');
    expect(Reader::query()->count())->toBe(2);

    // A provider the newsroom did not switch on is not there.
    $this->get('/cont/conectare/facebook')->assertNotFound();
});

it('keeps a reading list, follows and an opt-in history', function (): void {
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga']);
    $author = newAuthor('Ioana Marin');
    $story = publishedArticle(['headline' => 'Apele cresc la Sulina', 'author_ids' => [$author->id]]);
    $this->actingAs($reader, 'reader');

    $this->post('/cont/de-citit', ['article_id' => $story->id, 'saved' => '1'])->assertRedirect();
    $this->get('/cont')->assertSee('Apele cresc la Sulina');

    $this->post('/cont/urmaresc', ['type' => 'author', 'id' => $author->id, 'following' => '1'])->assertRedirect();
    $this->get('/cont/urmaresc')->assertSeeInOrder(['Ioana Marin', 'Apele cresc la Sulina']);

    $lists = resolve(ReaderLists::class);
    $lists->recordRead($reader->id, $story->id);
    expect($lists->history($reader->id))->toBe([]);

    $this->put('/cont/preferinte', ['theme' => 'dark', 'large_text' => '1', 'history' => '1'])->assertRedirect('/cont/preferinte');
    // A real request loads the reader afresh; the test's signed-in model is refreshed by hand.
    $this->actingAs($reader->refresh(), 'reader');
    $lists->recordRead($reader->id, $story->id);
    $this->get('/cont/istoric')->assertSee('Apele cresc la Sulina');
    $this->get('/'.$story->slug)->assertSee('data-bs-theme="dark"', false)->assertSee('nf-large-text');

    $this->put('/cont/preferinte', ['theme' => 'auto'])->assertRedirect();
    $this->actingAs($reader->refresh(), 'reader');
    expect($lists->history($reader->id))->toBe([]);
});

it('exports the account and erases it with the password', function (): void {
    Event::fake([ReaderDeleted::class]);
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga']);
    $this->actingAs($reader, 'reader');

    $this->get('/cont/datele-mele/export')->assertOk()->assertJsonPath('email', 'ana@example.ro');
    $this->delete('/cont/datele-mele', ['current_password' => 'greșită-greșită', 'confirm' => '1'])->assertSessionHasErrors('current_password');
    $this->delete('/cont/datele-mele', ['current_password' => 'o-parola-lunga', 'confirm' => '1'])->assertRedirect();

    expect(Reader::query()->count())->toBe(0);
    Event::assertDispatched(ReaderDeleted::class, static fn (ReaderDeleted $e): bool => $e->email === 'ana@example.ro');
});

it('serves the account pages in each edition, never indexed', function (): void {
    enableEditions('ro', 'en');

    $this->get('/en/account/sign-in')->assertOk()->assertSee('Sign in')->assertSee('noindex, nofollow', false);
    $this->get('/cont/intrare')->assertOk()->assertSee('Intră în cont');
    $this->get('/en/account')->assertRedirect('/en/account/sign-in');
});

it('shows Save on stories and Follow on author pages, and brings a signed-out reader back after signing in', function (): void {
    $author = newAuthor('Ioana Marin');
    $story = publishedArticle(['headline' => 'Apele cresc la Sulina', 'author_ids' => [$author->id]]);

    $this->get('/'.$story->slug)->assertSee('Salvează')->assertSee('/cont/intrare?next=%2F'.$story->slug, false);
    $this->get('/cont/intrare?next=%2F'.$story->slug)->assertOk();
    Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga']);
    $this->post('/cont/intrare', ['email' => 'ana@example.ro', 'password' => 'o-parola-lunga'])->assertRedirect(url('/'.$story->slug));

    $this->post('/cont/de-citit', ['article_id' => $story->id, 'saved' => '1']);
    $this->get('/'.$story->slug)->assertSee('aria-pressed="true"', false)->assertSee('Salvat');
    $this->get('/autor/'.$author->slug)->assertSee('Urmărește Ioana Marin');

    // Another site's address is never a way back.
    $this->post('/cont/iesire');
    $this->get('/cont/intrare?next=%2F%2Fexample.com');
    $this->post('/cont/intrare', ['email' => 'ana@example.ro', 'password' => 'o-parola-lunga'])->assertRedirect('/cont');
});

it('records what a reader opens only after they turn history on', function (): void {
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga']);
    $story = publishedArticle(['headline' => 'Apele cresc la Sulina']);
    $this->actingAs($reader, 'reader')->get('/'.$story->slug)->assertOk();
    expect(DB::table('reading_history')->count())->toBe(0);

    $reader->update(['history_enabled' => true]);
    $this->actingAs($reader->refresh(), 'reader')->get('/'.$story->slug)->assertOk();
    expect(DB::table('reading_history')->where('reader_id', $reader->id)->value('article_id'))->toBe($story->id);
});
