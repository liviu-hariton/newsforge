<?php

declare(strict_types=1);

namespace App\Support\Demo;

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Models\Article;
use App\Modules\Editorial\Actions\MoveStory;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\Stage;
use App\Modules\Editorial\Support\Workflows;
use App\Modules\Planning\Actions\SaveItem;
use App\Modules\Planning\Actions\StartStory;
use App\Modules\Planning\Data\ItemStatus;
use App\Modules\Planning\Models\PlanningItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The demo newsroom's day on the planning board: its reporters as staff,
 * ideas, assignments, stories being written, edited and waiting for
 * sign-off, and a story already published. The demo is rebuilt every night,
 * so "today" is always the day a visitor sees.
 */
final readonly class GazetaDelteiPlanning
{
    /** Staff accounts for the demo's reporters: no one signs in with them (random passwords). */
    private const array STAFF = [
        'ioana' => ['Ioana Marin', SystemRole::Reporter],
        'radu' => ['Radu Pavel', SystemRole::Reporter],
        'victor' => ['Victor Neagu', SystemRole::Reporter],
        'ana' => ['Ana Lungu', SystemRole::Reporter],
        'mihai' => ['Mihai Dobre', SystemRole::DeskEditor],
        'dan' => ['Dan Iordache', SystemRole::Photographer],
    ];

    public function __construct(
        private SaveItem $items,
        private StartStory $start,
        private MoveStory $move,
        private Workflows $workflows,
        private SaveArticle $save,
    ) {}

    /**
     * @param  array<string, int>  $sections  section key => category id
     * @param  array<string, int>  $authors  person key => author id
     * @param  'ro'|'en'  $main  the language the newsroom works in
     * @return int the planning items made
     */
    public function build(User $owner, array $sections, array $authors, string $main, ?Article $published = null): int
    {
        $desk = Desk::query()->oldest('id')->first();

        if (! $desk instanceof Desk) {
            return 0;
        }

        $say = static fn (string $ro, string $en): string => $main === 'en' ? $en : $ro;
        $staff = $this->staff();
        $desk->members()->syncWithoutDetaching(array_map(static fn (User $user): int => $user->id, $staff));

        $today = CarbonImmutable::today();
        $tomorrow = $today->addDay();
        $due = static fn (string $time): string => $today->toDateString().' '.$time;

        // Ideas, not yet anyone's.
        $this->plan($owner, $desk, $today, $say('Programul de iarnă al navelor de pasageri Tulcea–Sulina', 'The winter timetable of the Tulcea–Sulina passenger boats'), ['angle' => $say('Ce se schimbă pentru navetiști și pentru elevii din Delta', 'What changes for commuters and for pupils in the Delta')]);
        $this->plan($owner, $desk, $today, $say('Școala din Crișan se redeschide după inundație', 'Crișan school reopens after the flood'), ['format' => 'photo', 'needs_photo' => true, 'photo_note' => $say('Copiii la sosire, lumina de dimineață', 'Children arriving, in the morning light')]);
        $this->plan($owner, $desk, $today, $say('Ultimul constructor de bărci din Mila 23', 'The last boat builder in Mila 23'), ['format' => 'video', 'angle' => $say('Un reportaj video de trei minute, în atelier', 'A three-minute video report from the workshop')]);

        // Assigned, not started.
        $this->plan($owner, $desk, $today, $say('Votul pentru licitația podului peste canal', 'The vote on the tender for the canal bridge'), ['assignee_id' => $staff['ana']->id, 'due_at' => $due('16:00'), 'length' => $say('600 de cuvinte', '600 words')]);
        $this->plan($owner, $desk, $today, $say('Pescarii protestează față de noile cote', 'Fishermen protest against the new quotas'), ['assignee_id' => $staff['radu']->id, 'photographer_id' => $staff['dan']->id, 'needs_photo' => true, 'due_at' => $due('18:00'), 'length' => $say('500 de cuvinte', '500 words')]);

        // Started: being written, edited, or waiting for the desk editor's sign-off.
        $stories = [
            [$say('Cota apei la Sulina: ce arată mirele în seara asta', 'The water level at Sulina: what the gauges show tonight'), 'ioana', StageKind::Writing, '17:00', 'mediu', null],
            [$say('Familiile evacuate din Crișan se întorc acasă', 'Families evacuated from Crișan return home'), 'radu', StageKind::Editing, '15:30', 'delta', [
                $say('p:Primele familii evacuate joi din Crișan s-au întors acasă duminică dimineață, după ce apa a scăzut sub cota de atenție.', 'p:The first families evacuated from Crișan on Thursday went home on Sunday morning, after the water fell below the warning level.'),
                $say('p:Pompierii au verificat casele una câte una înainte să le permită oamenilor să intre. În trei gospodării, beciurile sunt încă pline de apă.', 'p:Firefighters checked the houses one by one before letting people in. In three homes the cellars are still full of water.'),
            ]],
            [$say('Delta Tulcea aduce un portar nou înaintea derbiului', 'Delta Tulcea sign a new goalkeeper before the derby'), 'victor', StageKind::Signoff, '14:00', 'sport', [
                $say('p:Delta Tulcea a semnat luni cu un portar de 24 de ani, venit de la o echipă din Liga a II-a, cu o săptămână înaintea derbiului.', 'p:Delta Tulcea signed a 24-year-old goalkeeper from a Liga II side on Monday, a week before the derby.'),
                $say('p:Antrenorul spune că transferul era pregătit din vară și că noul portar va fi titular de sâmbătă.', 'p:The coach says the transfer had been planned since the summer and that the new goalkeeper will start from Saturday.'),
            ]],
            [$say('Votul pe buget, linie cu linie', 'The budget vote, line by line'), 'mihai', StageKind::Signoff, '13:00', 'politica', [
                $say('p:Consiliul județean a aprobat joi seară bugetul pe 2027 cu 19 voturi pentru și 12 împotrivă, după o dezbatere de patru ore.', 'p:The county council passed the 2027 budget on Thursday evening by 19 votes to 12, after a four-hour debate.'),
                $say('p:Drumurile și podurile primesc 31% din bani, cea mai mare parte din ultimii zece ani.', 'p:Roads and bridges get 31% of the money, the largest share in ten years.'),
                $say('h:Unde se duc banii', 'h:Where the money goes'),
                $say('f:Bugetul pe 2027|Drumuri și poduri: 31%|Școli: 22%|Spitalul județean: 18%|Iluminat și transport: 9%', 'f:The 2027 budget|Roads and bridges: 31%|Schools: 22%|The county hospital: 18%|Lighting and transport: 9%'),
                $say('q:Construim drumuri spre sate care se golesc.|un consilier al opoziției', 'q:We are building roads to villages that are emptying.|an opposition councillor'),
            ]],
        ];

        foreach ($stories as [$title, $who, $stage, $time, $section, $body]) {
            $planned = $this->plan($owner, $desk, $today, $title, ['assignee_id' => $staff[$who]->id, 'due_at' => $due($time), 'length' => $say('500 de cuvinte', '500 words')]);
            $articleId = $this->start->handle($planned, $owner->id);

            if ($body !== null) {
                $article = Article::query()->findOrFail($articleId);
                $this->save->handle($article, [
                    'headline' => $title,
                    'body' => GazetaDeltei::document($body),
                    'genre' => 'news',
                    'category_id' => $sections[$section] ?? null,
                    'author_ids' => isset($authors[$who]) ? [$authors[$who]] : [],
                    'locale' => $article->locale,
                ], $owner->id);
            }

            $this->advance($articleId, $stage, $owner);
        }

        // Already out: the board counts it as published.
        if ($published instanceof Article) {
            $this->plan($owner, $desk, $today, $say('Apele Dunării la Sulina', 'The Danube at Sulina'), ['assignee_id' => $staff['mihai']->id, 'due_at' => $due('08:00')])
                ->forceFill(['article_id' => $published->id, 'status' => ItemStatus::Started])->save();
        }

        // Tomorrow's ideas.
        $this->plan($owner, $desk, $today, $say('Festivalul de film: ce merită văzut în prima seară', 'The film festival: what to see on the first night'), ['day' => $tomorrow->toDateString()]);
        $this->plan($owner, $desk, $today, $say('Cât costă o casă pe piloni', 'What a house on stilts costs'), ['angle' => $say('Prețurile lemnului și ale manoperei, comparate cu acum zece ani', 'The price of timber and labour, compared with ten years ago'), 'day' => $tomorrow->toDateString(), 'assignee_id' => $staff['ioana']->id]);

        return PlanningItem::query()->count();
    }

    /** @param  array{angle?: string, day?: string, due_at?: string, length?: string, format?: string, needs_photo?: bool, photo_note?: string, assignee_id?: int, photographer_id?: int}  $options */
    private function plan(User $owner, Desk $desk, CarbonImmutable $today, string $title, array $options = []): PlanningItem
    {
        return $this->items->handle(new PlanningItem, [
            'title' => $title,
            'angle' => $options['angle'] ?? null,
            'desk_id' => $desk->id,
            'day' => $options['day'] ?? $today->toDateString(),
            'due_at' => $options['due_at'] ?? null,
            'length' => $options['length'] ?? null,
            'format' => $options['format'] ?? 'text',
            'needs_photo' => $options['needs_photo'] ?? false,
            'photo_note' => $options['photo_note'] ?? null,
            'assignee_id' => $options['assignee_id'] ?? null,
            'photographer_id' => $options['photographer_id'] ?? null,
        ], $owner->id);
    }

    /** @return array<string, User> */
    private function staff(): array
    {
        $staff = [];

        foreach (self::STAFF as $key => [$name, $role]) {
            $user = User::query()->firstOrNew(['email' => $key.'@gazeta-deltei.test']);
            $user->forceFill(['name' => $name, 'password' => Str::password(32), 'email_verified_at' => now()])->save();
            $user->syncRoles([$role->value]);
            $staff[$key] = $user;
        }

        return $staff;
    }

    /** Moves a started story along the desk's workflow, stage by stage, up to $target. */
    private function advance(int $articleId, StageKind $target, User $owner): void
    {
        foreach ([StageKind::Editing, StageKind::Signoff] as $step) {
            if ($target === StageKind::Writing || ($target === StageKind::Editing && $step === StageKind::Signoff)) {
                return;
            }

            $stage = $this->workflows->stages($this->workflows->state($articleId, $owner))->first(static fn (Stage $stage): bool => $stage->kind === $step);

            if ($stage instanceof Stage) {
                $this->move->handle($articleId, $stage, $owner);
            }
        }
    }
}
