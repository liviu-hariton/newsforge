<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Models\Reader;
use App\Modules\Content\Models\Article;
use App\Modules\Membership\Access\GroupAccess;
use App\Modules\Membership\Http\Controllers\Admin\GroupController;
use App\Modules\Membership\Models\Group;
use App\Modules\Membership\Models\GroupInvite;
use App\Modules\Membership\Models\GroupMember;
use App\Modules\Membership\Notifications\GroupInvitation;
use Illuminate\Support\Facades\Notification;

/*
| Group plans (PLAN › Corporate/group plans): an organisation's people read
| members-only stories through seats (invitation or e-mail domain) or from
| its network, only while the plan is on and inside its dates.
*/

function lockedStory(string $headline = 'Bugetul bibliotecii'): Article
{
    return publishedArticle(['headline' => $headline, 'is_premium' => true, 'body' => paragraphs('Primul paragraf.', 'Al doilea paragraf.', 'Al treilea paragraf.', 'Paragraful ascuns de paywall.')]);
}

function library(array $overrides = []): Group
{
    $group = Group::query()->create($overrides + ['name' => 'Biblioteca Județeană Tulcea', 'seats' => 2, 'email_domains' => ['bibliotecatulcea.ro'], 'ip_ranges' => ['193.231.20.0/24'], 'starts_on' => now()->subDay()->toDateString(), 'is_active' => true]);
    GroupAccess::forget();

    return $group;
}

it('opens members-only stories to everyone on the group\'s network, without signing in', function (): void {
    $story = lockedStory();
    library();

    $this->withServerVariables(['REMOTE_ADDR' => '193.231.20.77'])->get('/'.$story->slug)->assertSee('Paragraful ascuns de paywall.');
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])->get('/'.$story->slug)->assertDontSee('Paragraful ascuns de paywall.');
});

it('gives a seat to a confirmed reader at the group\'s domain while seats are left', function (): void {
    $story = lockedStory();
    $group = library(['seats' => 1, 'ip_ranges' => []]);
    $ana = Reader::query()->create(['email' => 'ana@bibliotecatulcea.ro', 'name' => 'Ana', 'email_verified_at' => now()]);
    $unconfirmed = Reader::query()->create(['email' => 'ion@bibliotecatulcea.ro', 'name' => 'Ion']);
    $late = Reader::query()->create(['email' => 'maria@bibliotecatulcea.ro', 'name' => 'Maria', 'email_verified_at' => now()]);

    $this->actingAs($unconfirmed, 'reader')->get('/'.$story->slug)->assertDontSee('Paragraful ascuns de paywall.');
    $this->flushSession();
    $this->actingAs($ana, 'reader')->get('/'.$story->slug)->assertSee('Paragraful ascuns de paywall.');
    expect(GroupMember::query()->where('group_id', $group->id)->pluck('via', 'reader_id')->all())->toBe([$ana->id => 'domain']);

    // The one seat is taken.
    $this->flushSession();
    $this->actingAs($late, 'reader')->get('/'.$story->slug)->assertDontSee('Paragraful ascuns de paywall.');
});

it('invites people by e-mail; the link gives a seat once', function (): void {
    Notification::fake();
    $story = lockedStory();
    $group = library(['email_domains' => [], 'ip_ranges' => [], 'seats' => 5]);
    $staff = adminUser(SystemRole::Owner);

    $this->actingAs($staff)->post(route('admin.membership.groups.invite', $group), ['emails' => "elev1@scoala.ro\nelev1@scoala.ro, nu-e-adresa", 'locale' => 'ro'])->assertSessionHasErrors('emails.2', null, 'invite');
    $this->actingAs($staff)->post(route('admin.membership.groups.invite', $group), ['emails' => "elev1@scoala.ro\nELEV1@scoala.ro", 'locale' => 'ro'])->assertSessionHas('status');

    $token = null;
    Notification::assertSentOnDemand(GroupInvitation::class, function (GroupInvitation $n) use (&$token): bool {
        $token = $n->token;

        return true;
    });
    expect(GroupInvite::query()->count())->toBe(1)->and($token)->toBeString();

    $this->get('/acces-grup/'.$token)->assertOk()->assertSee(__('membership.groups.join.sign_in'));
    $reader = Reader::query()->create(['email' => 'mihai@gmail.com', 'name' => 'Mihai', 'email_verified_at' => now()]);
    $this->actingAs($reader, 'reader')->get('/acces-grup/'.$token)->assertOk()->assertSee(__('membership.groups.join.take'));
    $this->actingAs($reader, 'reader')->post('/acces-grup/'.$token)->assertRedirect();
    $this->actingAs($reader, 'reader')->get('/'.$story->slug)->assertSee('Paragraful ascuns de paywall.');

    $other = Reader::query()->create(['email' => 'altcineva@gmail.com', 'name' => 'Altcineva', 'email_verified_at' => now()]);
    $this->flushSession();
    $this->actingAs($other, 'reader')->post('/acces-grup/'.$token)->assertSessionHas('group_join', 'invalid');
    $this->actingAs($other, 'reader')->get('/'.$story->slug)->assertDontSee('Paragraful ascuns de paywall.');
});

it('stops access when the plan is switched off, ends, or the seat is freed', function (): void {
    $story = lockedStory();
    $group = library(['ip_ranges' => []]);
    $ana = Reader::query()->create(['email' => 'ana@bibliotecatulcea.ro', 'name' => 'Ana', 'email_verified_at' => now()]);
    $this->actingAs($ana, 'reader')->get('/'.$story->slug)->assertSee('Paragraful ascuns de paywall.');
    $staff = adminUser(SystemRole::Owner);

    $this->actingAs($staff)->put(route('admin.membership.groups.update', $group), ['name' => $group->name, 'seats' => 2, 'email_domains' => 'bibliotecatulcea.ro', 'ip_ranges' => '', 'starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->subDay()->toDateString(), 'is_active' => '1'])->assertRedirect();
    $this->actingAs($ana, 'reader')->get('/'.$story->slug)->assertDontSee('Paragraful ascuns de paywall.');

    $this->actingAs($staff)->put(route('admin.membership.groups.update', $group), ['name' => $group->name, 'seats' => 2, 'email_domains' => 'bibliotecatulcea.ro', 'ip_ranges' => '', 'starts_on' => now()->subMonth()->toDateString(), 'is_active' => '0']);
    $this->actingAs($ana, 'reader')->get('/'.$story->slug)->assertDontSee('Paragraful ascuns de paywall.');

    // Without the domain on the plan, the domain seat goes; an invitation's seat stays until it is freed.
    $this->actingAs($staff)->put(route('admin.membership.groups.update', $group), ['name' => $group->name, 'seats' => 2, 'email_domains' => '', 'ip_ranges' => '', 'starts_on' => now()->subMonth()->toDateString(), 'is_active' => '1']);
    $this->actingAs($ana, 'reader')->get('/'.$story->slug)->assertDontSee('Paragraful ascuns de paywall.');
    expect(GroupMember::query()->count())->toBe(0);

    $member = GroupMember::query()->create(['group_id' => $group->id, 'reader_id' => $ana->id, 'via' => 'invite', 'created_at' => now()]);
    $this->actingAs($ana, 'reader')->get('/'.$story->slug)->assertSee('Paragraful ascuns de paywall.');
    $this->actingAs($staff)->delete(route('admin.membership.groups.members.destroy', [$group, $member]))->assertRedirect();
    $this->actingAs($ana, 'reader')->get('/'.$story->slug)->assertDontSee('Paragraful ascuns de paywall.');
});

it('checks the networks and keeps the page to people who manage memberships', function (): void {
    expect(GroupController::validRange('193.231.20.0/24'))->toBeTrue()
        ->and(GroupController::validRange('193.231.20.7'))->toBeTrue()
        ->and(GroupController::validRange('2001:db8::/48'))->toBeTrue()
        ->and(GroupController::validRange('0.0.0.0/0'))->toBeFalse()
        ->and(GroupController::validRange('10.0.0.0/8'))->toBeFalse()
        ->and(GroupController::validRange('nu-e-ip'))->toBeFalse();

    $this->actingAs(adminUser(SystemRole::DeskEditor))->get(route('admin.membership.groups.index'))->assertForbidden();
    $this->actingAs(adminUser(SystemRole::Owner))->post(route('admin.membership.groups.store'), ['name' => 'Școala Gimnazială nr. 1', 'starts_on' => now()->toDateString(), 'ip_ranges' => '0.0.0.0/0', 'is_active' => '1'])->assertSessionHasErrors('ip_ranges');
    $this->actingAs(adminUser(SystemRole::Owner))->post(route('admin.membership.groups.store'), ['name' => 'Școala Gimnazială nr. 1', 'starts_on' => now()->toDateString(), 'email_domains' => "@Scoala1.ro\nscoala1.ro", 'is_active' => '1'])->assertRedirect();
    expect(Group::query()->sole()->email_domains)->toBe(['scoala1.ro']);
});

it('frees a domain seat when the reader moves to another address', function (): void {
    $story = lockedStory();
    $group = library(['ip_ranges' => []]);
    $ana = Reader::query()->create(['email' => 'ana@bibliotecatulcea.ro', 'name' => 'Ana', 'email_verified_at' => now()]);
    $this->actingAs($ana, 'reader')->get('/'.$story->slug)->assertSee('Paragraful ascuns de paywall.');
    expect(GroupMember::query()->where('group_id', $group->id)->count())->toBe(1);

    $ana->forceFill(['email' => 'ana@gmail.com'])->save();
    $this->flushSession();
    $this->actingAs($ana->refresh(), 'reader')->get('/'.$story->slug)->assertDontSee('Paragraful ascuns de paywall.');
    expect(GroupMember::query()->where('group_id', $group->id)->count())->toBe(0);
});
