<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Api\Models\WebhookEndpoint;
use App\Modules\Audience\Models\Reader;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Models\CommentReport;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Models\StoryWorkflow;
use App\Modules\Editorial\Support\Workflows;
use App\Modules\Listings\Models\Listing;
use App\Modules\Live\Models\Coverage;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Plan;
use App\Modules\Planning\Data\ItemStatus;
use App\Modules\Planning\Models\PlanningItem;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Data\DashboardTile;
use App\Modules\Platform\Scheduler\Heartbeat;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    // Mid-morning, so "in two hours" is still today whenever the suite runs.
    $this->travelTo(now()->setTime(10, 0));
    resolve(Heartbeat::class)->beat();
});

/** A reporter's draft, moved to a stage of the given kind on the first desk. */
function dashboardDraft(User $writer, StageKind $kind): Article
{
    $author = newAuthor('Ioana Marin', $writer->id);
    $draft = resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Apele cresc la Sulina', 'body' => paragraphs('Text.'), 'author_ids' => [$author->id]], $writer->id);
    resolve(Workflows::class)->state($draft->id, $writer);
    StoryWorkflow::query()->whereKey($draft->id)->update(['stage_id' => Stage::query()->where('kind', $kind)->orderBy('position')->value('id')]);

    return $draft;
}

it('brings every module\'s figures, alerts and panels to the owner\'s dashboard', function (): void {
    $owner = adminUser();
    $reader = Reader::query()->create(['email' => 'ana@example.ro', 'name' => 'Ana', 'password' => 'o-parola-lunga', 'email_verified_at' => now()]);

    // Content and analytics: a story out today, read 120 times; an embargo lifting in two hours.
    $story = publishedArticle(['headline' => 'Apele Dunării au crescut cu 40 cm']);
    DB::table('page_views')->insert(['article_id' => $story->id, 'day' => now()->toDateString(), 'locale' => 'ro', 'views' => 120]);
    $embargo = resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Raportul Curții de Conturi', 'body' => paragraphs('Text.')], $owner->id);
    Article::query()->whereKey($embargo->id)->update(['status' => ArticleStatus::Scheduled, 'is_embargo' => true, 'published_at' => now()->addHours(2)]);

    // Membership: one member who joined this week.
    $plan = Plan::query()->create(['name' => ['ro' => 'Membru lunar'], 'interval' => 'month', 'interval_count' => 1, 'prices' => ['RON' => 2900], 'is_active' => true]);
    Membership::query()->create(['plan_id' => $plan->id, 'reader_id' => $reader->id, 'status' => MembershipStatus::Active, 'currency' => 'RON', 'amount' => 2900, 'interval' => 'month', 'interval_count' => 1, 'locale' => 'ro', 'started_at' => now()->subDay()]);

    // Comments: a held comment and a report open for 30 hours.
    $comment = Comment::query()->create(['article_id' => $story->id, 'reader_id' => $reader->id, 'author_name' => 'Ana', 'body' => 'Un comentariu.', 'status' => 'pending']);
    CommentReport::query()->create(['comment_id' => $comment->id, 'name' => 'X', 'email' => 'x@example.ro', 'category' => 'illegal', 'explanation' => 'De ce.', 'status' => 'open', 'locale' => 'ro'])
        ->forceFill(['created_at' => now()->subHours(30)])->save();

    // Listings, live coverage, a webhook switched off, today's budget and a draft being edited.
    Listing::query()->create(['type' => 'classified', 'status' => 'pending', 'locale' => 'ro', 'title' => 'Bicicletă', 'slug' => 'bicicleta', 'body' => 'Ca nouă.', 'reader_id' => $reader->id, 'contact_name' => 'X', 'contact_email' => 'x@example.ro', 'offer' => 'sale', 'seller' => 'private', 'locality' => 'Tulcea', 'submitted_at' => now()->subHour()]);
    Coverage::query()->create(['article_id' => $story->id, 'started_at' => now()->subMinutes(20)]);
    WebhookEndpoint::query()->create(['url' => 'https://parteneri.example.ro/hook', 'events' => ['article.published'], 'secret' => 'whsec_x', 'is_active' => false, 'failures' => WebhookEndpoint::MAX_FAILURES, 'disabled_at' => now()->subHour()]);
    PlanningItem::query()->create(['title' => 'Ședința de consiliu', 'format' => 'text', 'status' => ItemStatus::Assigned, 'assignee_id' => $owner->id, 'day' => now()->toDateString(), 'due_at' => now()->setTime(17, 0)]);
    dashboardDraft(adminUser(SystemRole::Reporter), StageKind::Editing);

    $this->actingAs($owner)->get(route('admin.dashboard'))->assertOk()
        ->assertSee('Publicate azi')->assertSee('Încă unul programat pentru mai târziu azi')->assertSee('Afișări azi')->assertSee('Membri')->assertSee('+1 săptămâna asta')
        ->assertSee('Moderare')->assertSee('O sesizare peste ținta de 24 h')
        ->assertSeeInOrder(['O sesizare despre un comentariu a depășit ținta de 24 ore.', 'Embargoul se ridică', 'Un anunț așteaptă verificarea.'])
        ->assertSee('Webhookul către parteneri.example.ro a fost oprit.')
        ->assertSee('În direct')->assertSee(route('admin.live.console', $story->id), false)
        ->assertSee('Cele mai citite azi')->assertSee('120')
        ->assertSee('Programate')->assertSee('Raportul Curții de Conturi')
        ->assertSee('Planul zilei')->assertSee('Ședința de consiliu')->assertSee('17:00')
        ->assertSee('Te așteaptă')->assertSee('Apele cresc la Sulina');
});

it('shows a reporter only what their permissions reach', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    publishedArticle(['headline' => 'Povestea altcuiva']);
    dashboardDraft($reporter, StageKind::Editing);

    $this->actingAs($reporter)->get(route('admin.dashboard'))->assertOk()
        ->assertSee('Publicate azi')
        ->assertDontSee('Afișări azi')->assertDontSee('Moderare')->assertDontSee('Membri')
        // Their own story waits for an editor, not for them; they see it among their own.
        ->assertDontSee('Te așteaptă')
        ->assertSee('Articolele tale în lucru')->assertSee('Apele cresc la Sulina');
});

it('counts only the stories of a writer who may not edit others\'', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    publishedArticle(['headline' => 'Povestea altcuiva']);

    $published = static fn (User $user): ?string => collect(resolve(Dashboard::class)->for($user)->tiles)
        ->first(static fn (DashboardTile $tile): bool => $tile->label === 'Publicate azi')?->value;

    expect($published($reporter))->toBe('0')->and($published(adminUser()))->toBe('1');
});

it('gives the board\'s editors the drafts on their desks', function (): void {
    $editor = adminUser(SystemRole::DeskEditor);
    Desk::query()->firstOrFail()->members()->attach($editor->id, ['is_editor' => true]);
    dashboardDraft(adminUser(SystemRole::Reporter), StageKind::Signoff);

    $this->actingAs($editor)->get(route('admin.dashboard'))->assertOk()
        ->assertSee('Te așteaptă')->assertSee('Apele cresc la Sulina');
});
