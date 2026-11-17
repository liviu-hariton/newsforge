<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Models\Reader;
use App\Modules\Membership\Engine\DatabasePrompts;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Plan;
use App\Modules\Membership\Models\Prompt;
use App\Modules\Newsletters\Models\NewsletterList;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;

/*
| Prompts: at the end of a story read in full, by audience and section,
| capped per browser; shown, clicked and converted are counted.
*/
function prompt(array $data = []): Prompt
{
    return Prompt::query()->create(['name' => 'Devino membru', 'kind' => 'membership', 'locale' => 'ro', 'headline' => 'Îți place ce citești?', 'text' => 'Membrii ne țin independenți.', 'button' => 'Devino membru', 'audience' => 'non_members', 'every_days' => 3, 'is_active' => true, ...$data]);
}

it('asks at the end of a story, once every few days per browser, and counts it', function (): void {
    $prompt = prompt();
    $story = publishedArticle(['headline' => 'Apele cresc']);

    $first = $this->get('/'.$story->slug)->assertSee('Îți place ce citești?');
    $cookie = $first->getCookie(DatabasePrompts::COOKIE)?->getValue();
    $this->withCookie(DatabasePrompts::COOKIE, (string) $cookie)->get('/'.$story->slug)->assertDontSee('Îți place ce citești?');
    expect($prompt->refresh()->impressions)->toBe(1);

    $this->travel(4)->days();
    $this->withCookie(DatabasePrompts::COOKIE, (string) $cookie)->get('/'.$story->slug)->assertSee('Îți place ce citești?');
});

it('shows the membership ask to non-members only, and only in its sections', function (): void {
    $section = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Delta']]);
    prompt(['category_ids' => [$section->id]]);
    $outside = publishedArticle(['headline' => 'Alt subiect']);
    $this->get('/'.$outside->slug)->assertDontSee('Îți place ce citești?');

    $inside = publishedArticle(['headline' => 'În Deltă', 'category_id' => $section->id]);
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana']);
    $plan = Plan::query()->create(['name' => ['ro' => 'Lunar'], 'interval' => 'month', 'interval_count' => 1, 'prices' => ['RON' => 2900]]);
    Membership::query()->create(['plan_id' => $plan->id, 'reader_id' => $reader->id, 'status' => 'active', 'currency' => 'RON', 'amount' => 2900, 'interval' => 'month', 'interval_count' => 1, 'started_at' => now(), 'current_period_end' => now()->addMonth()]);
    $this->actingAs($reader, 'reader')->get('/'.$inside->slug)->assertDontSee('Îți place ce citești?');
});

it('counts a click and the membership that followed it', function (): void {
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'demo', 'is_enabled' => true, 'is_default' => true, 'credentials' => []]);
    $plan = Plan::query()->create(['name' => ['ro' => 'Lunar'], 'interval' => 'month', 'interval_count' => 1, 'prices' => ['RON' => 2900], 'is_active' => true]);
    $prompt = prompt();
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'email_verified_at' => now()]);

    $this->actingAs($reader, 'reader')->get('/p/'.$prompt->id)->assertRedirect(url('/abonare'));
    $to = $this->post('/abonare', ['plan' => $plan->id, 'terms' => '1']);
    $page = $this->get((string) $to->headers->get('Location'));
    preg_match('#action="([^"]+)"#', (string) $page->getContent(), $action);
    $this->get((string) $this->post(html_entity_decode($action[1]), ['outcome' => 'paid'])->headers->get('Location'));

    expect($prompt->refresh()->clicks)->toBe(1)->and(Membership::query()->sole()->prompt_id)->toBe($prompt->id);
    $this->actingAs(adminUser(SystemRole::AudienceManager))->get(route('admin.membership.prompts.index'))->assertOk()->assertSee('Devino membru');
});

it('subscribes to a newsletter right in the prompt, and never shows a prompt beside the paywall', function (): void {
    $list = NewsletterList::query()->create(['locale' => 'ro', 'name' => 'Delta, dimineața', 'kind' => 'manual']);
    prompt(['kind' => 'newsletter', 'newsletter_list_id' => $list->id, 'headline' => 'Delta, în fiecare dimineață', 'button' => 'Abonează-mă', 'audience' => 'everyone']);

    $free = publishedArticle(['headline' => 'Gratuit']);
    $this->get('/'.$free->slug)->assertSee('Delta, în fiecare dimineață')->assertSee('name="lists[]" value="'.$list->id.'"', false);

    $premium = publishedArticle(['headline' => 'Pentru membri', 'is_premium' => true, 'body' => paragraphs('Unu.', 'Doi.', 'Trei.', 'Patru.')]);
    $this->flushSession();
    $this->get('/'.$premium->slug)->assertDontSee('Delta, în fiecare dimineață');
});
