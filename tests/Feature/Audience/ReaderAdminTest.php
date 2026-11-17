<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Contracts\ReaderGroups;
use App\Modules\Audience\Models\Reader;
use App\Modules\Audience\Models\ReaderGroup;
use Illuminate\Support\Facades\DB;

/*
| Readers in the admin: finding an account, closing it, groups (by hand or by
| a confirmed address at the group's domain), erasure.
*/
it('lists readers for those who may see them, and closes an account so it cannot sign in', function (): void {
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga']);
    $manager = adminUser(SystemRole::AudienceManager);

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.readers.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('admin.readers.index', ['q' => 'ana']))->assertOk()->assertSee('ana@example.ro');
    $this->actingAs($manager)->get(route('admin.readers.show', $reader))->assertOk()->assertSee('Închide contul');

    $this->actingAs($manager)->put(route('admin.readers.status', $reader), ['close' => '1'])->assertRedirect();
    expect($reader->refresh()->banned_at)->not->toBeNull();

    $this->post('/cont/intrare', ['email' => 'ana@example.ro', 'password' => 'o-parola-lunga'])->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toBe(__('audience.errors.banned'));

    // A moderator sees accounts but does not change them.
    $this->actingAs(adminUser(SystemRole::Moderator))->put(route('admin.readers.status', $reader), ['close' => '0'])->assertForbidden();
});

it('puts readers in groups by hand or by a confirmed address at the group\'s domain', function (): void {
    $manager = adminUser(SystemRole::AudienceManager);
    $student = Reader::query()->create(['email' => 'elev@liceul-tulcea.ro', 'name' => 'Elev', 'email_verified_at' => now()]);
    $unconfirmed = Reader::query()->create(['email' => 'alt@liceul-tulcea.ro', 'name' => 'Alt']);
    $partner = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana']);

    $this->actingAs($manager)->post(route('admin.readers.groups.store'), ['name' => 'Liceul Tulcea', 'email_domain' => '@Liceul-Tulcea.ro'])->assertRedirect();
    $school = ReaderGroup::query()->sole();
    expect($school->email_domain)->toBe('liceul-tulcea.ro');

    $this->actingAs($manager)->post(route('admin.readers.groups.store'), ['name' => 'Parteneri'])->assertRedirect();
    $partners = ReaderGroup::query()->where('name', 'Parteneri')->sole();
    $this->actingAs($manager)->post(route('admin.readers.groups.members.add', $partners), ['emails' => "ana@example.ro\nnimeni@example.ro"])->assertSessionHas('missing', ['nimeni@example.ro']);

    $groups = resolve(ReaderGroups::class);
    expect($groups->of($student->id))->toBe([$school->id])
        ->and($groups->of($unconfirmed->id))->toBe([])
        ->and($groups->of($partner->id))->toBe([$partners->id]);
});

it('erases an account after the password is confirmed again', function (): void {
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana']);
    $manager = adminUser(SystemRole::AudienceManager);

    $this->actingAs($manager)->delete(route('admin.readers.destroy', $reader))->assertRedirect(route('password.confirm'));
    $this->actingAs($manager)->withSession(['auth.password_confirmed_at' => time()])->delete(route('admin.readers.destroy', $reader))->assertRedirect(route('admin.readers.index'));

    expect(Reader::query()->count())->toBe(0)
        ->and(DB::table('activity_log')->where('log_name', 'readers')->where('description', 'erased a reader account')->exists())->toBeTrue();
});
