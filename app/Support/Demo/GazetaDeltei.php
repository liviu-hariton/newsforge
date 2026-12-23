<?php

declare(strict_types=1);

namespace App\Support\Demo;

use App\Models\User;
use App\Modules\Content\Actions\AddArticleUpdate;
use App\Modules\Content\Actions\CreateTranslation;
use App\Modules\Content\Actions\PublishArticle;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Actions\SaveAuthor;
use App\Modules\Content\Actions\SavePage;
use App\Modules\Content\Data\UpdateKind;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;
use App\Modules\Content\Models\Page;
use App\Modules\Fronts\Models\BreakingBanner;
use App\Modules\Fronts\Models\Menu;
use App\Modules\Fronts\Models\MenuItem;
use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Media\Models\MediaItem;
use App\Modules\Platform\Settings\EditionSettings;
use App\Modules\Platform\Settings\NewsroomSettings;
use App\Modules\Search\Actions\RebuildSearchIndex;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Actions\SaveTerm;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Topic;
use App\Modules\Trust\Actions\SaveOwnership;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/**
 * The demo newsroom, "Gazeta Deltei" (PLAN › Project website and demo): an
 * invented local newsroom in the Danube Delta, built through the app's own
 * actions so it exercises the same code a real newsroom does. People,
 * quotes and events are invented; the tagline and the About page say so.
 */
final readonly class GazetaDeltei
{
    private const array CREDIT = ['ro' => 'Ilustrație: Gazeta Deltei (demo)', 'en' => 'Illustration: Gazeta Deltei (demo)'];

    /** @var array<string, array{ro: string, en: string}> */
    private const array SECTIONS = [
        'delta' => ['ro' => 'Delta', 'en' => 'The Delta'],
        'local' => ['ro' => 'Local', 'en' => 'Local'],
        'mediu' => ['ro' => 'Mediu', 'en' => 'Environment'],
        'economie' => ['ro' => 'Economie', 'en' => 'Economy'],
        'politica' => ['ro' => 'Politică', 'en' => 'Politics'],
        'sport' => ['ro' => 'Sport', 'en' => 'Sport'],
        'cultura' => ['ro' => 'Cultură', 'en' => 'Culture'],
        'opinii' => ['ro' => 'Opinii', 'en' => 'Opinion'],
    ];

    /** @var array<string, array{ro: string, en: string}> */
    private const array BLURBS = [
        'delta' => ['ro' => 'Satele, apele și oamenii din Delta Dunării.', 'en' => 'The villages, waters and people of the Danube Delta.'],
        'local' => ['ro' => 'Orașul: transport, servicii publice, ce se schimbă pe strada ta.', 'en' => 'The town: transport, public services, what changes on your street.'],
        'mediu' => ['ro' => 'Fluviul, clima și natura din jurul nostru.', 'en' => 'The river, the climate and the nature around us.'],
        'economie' => ['ro' => 'Bani publici, pescuit, agricultură și locuri de muncă.', 'en' => 'Public money, fishing, farming and jobs.'],
        'politica' => ['ro' => 'Consiliul local, bugetele și deciziile care ne privesc.', 'en' => 'The council, the budgets and the decisions that affect us.'],
        'sport' => ['ro' => 'Fotbal, canotaj și sportul de lângă casă.', 'en' => 'Football, rowing and sport close to home.'],
        'cultura' => ['ro' => 'Film, cărți, festivaluri și oamenii care le fac.', 'en' => 'Film, books, festivals and the people behind them.'],
        'opinii' => ['ro' => 'Editoriale și opinii semnate.', 'en' => 'Editorials and signed opinion.'],
    ];

    /** @var array<string, array{name: string, ro: string, en: string, bio: string}> */
    private const array PEOPLE = [
        'ana' => ['name' => 'Ana Lungu', 'ro' => 'Redactor-șef', 'en' => 'Editor-in-chief', 'bio' => 'Conduce redacția din 2021. Înainte a fost reporter de investigații zece ani.', 'bio_en' => 'Has led the newsroom since 2021. Before that, an investigative reporter for ten years.'],
        'ioana' => ['name' => 'Ioana Marin', 'ro' => 'Reporter, Delta', 'en' => 'Delta reporter', 'bio' => 'Scrie despre satele din Delta și despre oamenii care trăiesc din apă.', 'bio_en' => 'Writes about the Delta villages and the people who live from the water.'],
        'radu' => ['name' => 'Radu Pavel', 'ro' => 'Reporter și fotoreporter', 'en' => 'Reporter and photographer', 'bio' => 'Acoperă orașul, transportul și situațiile de urgență.', 'bio_en' => 'Covers the town, transport and emergencies.'],
        'mihai' => ['name' => 'Mihai Dobre', 'ro' => 'Reporter, economie', 'en' => 'Economy reporter', 'bio' => 'Urmărește bugetele publice, agricultura și pescuitul.', 'bio_en' => 'Follows public budgets, farming and fishing.'],
        'elena' => ['name' => 'Elena Stoica', 'ro' => 'Editorialist și critic', 'en' => 'Columnist and critic', 'bio' => 'Scrie despre cultură și despre ce rămâne nespus în dezbaterile publice.', 'bio_en' => 'Writes about culture and about what goes unsaid in public debate.'],
        'victor' => ['name' => 'Victor Neagu', 'ro' => 'Reporter, sport', 'en' => 'Sports reporter', 'bio' => 'Urmărește fotbalul local și canotajul.', 'bio_en' => 'Follows local football and rowing.'],
    ];

    public function __construct(
        private SaveCategory $categories,
        private SaveTerm $terms,
        private SaveAuthor $authors,
        private UploadMedia $upload,
        private SaveArticle $save,
        private PublishArticle $publish,
        private CreateTranslation $translate,
        private AddArticleUpdate $updates,
        private SavePage $pages,
        private SaveOwnership $ownership,
        private RebuildSearchIndex $search,
        private GazetaDelteiListings $listings,
        private GazetaDelteiPlanning $planning,
        private SlugRegistry $slugs,
        private EditionSettings $settings,
    ) {}

    /** @return array{articles: int, pages: int, authors: int, listings: int, planning: int} what was built */
    public function build(?int $userId = null): array
    {
        $main = $this->identity();

        $sections = [];

        foreach (self::SECTIONS as $key => $name) {
            $sections[$key] = $this->categories->handle(new Category, ['parent_id' => null, 'name' => $name, 'description' => self::BLURBS[$key]])->id;
        }

        // The main menu in the newsroom's own order (otherwise sections list alphabetically).
        foreach (['ro', 'en'] as $locale) {
            $menu = Menu::query()->firstOrCreate(['location' => 'main', 'locale' => $locale]);

            foreach (array_keys(self::SECTIONS) as $position => $key) {
                MenuItem::query()->create(['menu_id' => $menu->id, 'position' => $position, 'label' => self::SECTIONS[$key][$locale], 'target_type' => Category::TYPE, 'target_id' => $sections[$key]]);
            }
        }

        $topics = [
            'ape-mari' => $this->terms->handle(new Topic, ['title' => ['ro' => 'Apele mari din 2026', 'en' => 'The 2026 floods'], 'description' => ['ro' => 'Creșterea Dunării, evacuările și ce urmează.', 'en' => 'The rising Danube, the evacuations and what comes next.']])->id,
            'sate-pe-apa' => $this->terms->handle(new Topic, ['title' => ['ro' => 'Satele de pe apă', 'en' => 'Villages on the water'], 'description' => ['ro' => 'O serie despre comunitățile din Delta care aleg să rămână.', 'en' => 'A series about Delta communities that choose to stay.'], 'is_series' => true])->id,
        ];

        $people = [];
        $seed = 0;

        foreach (self::PEOPLE as $key => $person) {
            $photo = $this->image(SampleImages::portrait($seed++), 'portret-'.$key.'.jpg', ['ro' => $person['name'], 'en' => $person['name']], null);
            $people[$key] = $this->authors->handle(new Author, [
                'name' => $person['name'],
                'photo_media_id' => $photo->id,
                'job_title' => ['ro' => $person['ro'], 'en' => $person['en']],
                'bio' => ['ro' => $person['bio'], 'en' => $person['bio_en']],
                'email' => explode(' ', mb_strtolower($person['name']))[0].'@gazeta-deltei.test',
            ])->id;
        }

        $stories = [];
        $english = [];

        foreach (GazetaDelteiStories::all() as $story) {
            $translation = GazetaDelteiStories::english()[$story['key']] ?? null;
            $media = $this->image(SampleImages::scene($story['scene'], $story['seed']), $story['key'].'.jpg', ['ro' => $story['alt'], 'en' => $translation['alt'] ?? null], ['ro' => $story['caption'], 'en' => $translation['caption'] ?? null]);
            $article = $this->save->handle(new Article, [
                'headline' => $story['headline'],
                'standfirst' => $story['standfirst'],
                'body' => self::document($story['body']),
                'genre' => $story['genre'],
                'genre_data' => $story['genre_data'] ?? [],
                'category_id' => $sections[$story['section']],
                'lead_media_id' => $media->id,
                'tags' => $story['tags'],
                'topic_ids' => array_map(static fn (string $topic): int => $topics[$topic], $story['topics'] ?? []),
                'author_ids' => array_map(static fn (string $person): int => $people[$person], $story['authors']),
                'is_premium' => $story['premium'] ?? false,
                'locale' => 'ro',
            ], $userId);

            $this->at(CarbonImmutable::now()->subHours($story['hours']), fn (): Article => $this->publish->handle($article, null, $userId));
            $stories[$story['key']] = $article->refresh();

            if ($translation !== null) {
                $copy = $this->translate->handle($article, 'en', $userId);
                $this->save->handle($copy, [
                    'headline' => $translation['headline'],
                    'standfirst' => $translation['standfirst'],
                    'body' => self::document($translation['body']),
                    // The copy starts with the Romanian headline's slug: give the English edition English addresses.
                    'slug' => Str::slug($translation['headline']),
                    'genre' => $story['genre'],
                    'genre_data' => $story['genre_data'] ?? [],
                    'category_id' => $sections[$story['section']],
                    'lead_media_id' => $media->id,
                    'tags' => $translation['tags'],
                    'topic_ids' => array_map(static fn (string $topic): int => $topics[$topic], $story['topics'] ?? []),
                    'author_ids' => array_map(static fn (string $person): int => $people[$person], $story['authors']),
                    'is_premium' => $story['premium'] ?? false,
                    'locale' => 'en',
                ], $userId);
                $this->at(CarbonImmutable::now()->subHours(max(1, $story['hours'] - 1)), fn (): Article => $this->publish->handle($copy->refresh(), null, $userId));
                $english[$story['key']] = $copy->refresh();
            }
        }

        $this->at(CarbonImmutable::now()->subHours(3), fn (): mixed => $this->updates->handle($stories['mila-23'], UpdateKind::Clarification, 'Gheorghe Ivanov are 71 de ani, nu 73, cum am scris inițial.', $userId));
        $this->at(CarbonImmutable::now()->subHours(30), fn (): mixed => $this->updates->handle($stories['buget-rectificat'], UpdateKind::Correction, 'Graficul inversa sumele pentru iluminatul public și pentru burse. Graficul a fost înlocuit.', $userId));
        $this->at(CarbonImmutable::now()->subHours(2), fn (): mixed => $this->updates->handle($english['mila-23'], UpdateKind::Clarification, 'Gheorghe Ivanov is 71, not 73 as we first wrote.', $userId));
        $this->at(CarbonImmutable::now()->subHours(29), fn (): mixed => $this->updates->handle($english['buget-rectificat'], UpdateKind::Correction, 'The chart swapped the amounts for street lighting and for pupils’ grants. It has been replaced.', $userId));

        $banners = ['ro' => [$stories['ape-sulina'], 'Cod galben de inundații pe brațul Sulina până duminică'], 'en' => [$english['ape-sulina'], 'Yellow flood warning on the Sulina branch until Sunday']];

        foreach ($banners as $locale => [$story, $text]) {
            BreakingBanner::query()->create([
                'locale' => $locale,
                'kind' => 'developing',
                'text' => $text,
                'url' => $story->exists ? $this->slugs->url(Article::TYPE, $story->id, $locale) : null,
                'starts_at' => CarbonImmutable::now()->subHour(),
                'ends_at' => CarbonImmutable::now()->addDays(2),
                'created_by' => $userId,
            ]);
        }

        $pages = $this->trustPages($userId);
        $this->disclosure($main);
        $listings = $this->listings->build($userId);
        // The planning board needs someone to pitch and move stories: only with an owner account.
        $owner = $userId !== null ? User::query()->find($userId) : null;
        $planning = $owner instanceof User ? $this->planning->build($owner, $sections, $people, $main, ($main === 'en' ? $english : $stories)['ape-sulina']) : 0;
        $this->search->handle();

        return ['articles' => Article::query()->count(), 'pages' => $pages, 'authors' => count($people), 'listings' => $listings, 'planning' => $planning];
    }

    /**
     * The shorthand of GazetaDelteiStories as an editor document.
     *
     * @param  list<string>  $blocks
     * @return array<string, mixed>
     */
    public static function document(array $blocks): array
    {
        $text = static fn (string $value): array => ['type' => 'text', 'text' => $value];
        $paragraph = static fn (string $value): array => ['type' => 'paragraph', 'content' => [$text($value)]];
        $content = [];

        foreach ($blocks as $block) {
            [$kind, $value] = explode(':', $block, 2) + [1 => ''];
            $parts = explode('|', $value);

            $content[] = match ($kind) {
                'h' => ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [$text($value)]],
                'q' => ['type' => 'nfPullquote', 'attrs' => ['text' => $parts[0], 'cite' => $parts[1] ?? null]],
                'f' => ['type' => 'nfFactbox', 'attrs' => ['title' => array_shift($parts)], 'content' => [['type' => 'bulletList', 'content' => array_map(static fn (string $item): array => ['type' => 'listItem', 'content' => [$paragraph($item)]], $parts)]]],
                default => $paragraph($value),
            };
        }

        return ['type' => 'doc', 'content' => $content];
    }

    /**
     * Both editions, under the main one the install chose (APP_LOCALE after a
     * reset): what exists once, like the planning board, is in that language.
     *
     * @return 'ro'|'en'
     */
    private function identity(): string
    {
        $newsroom = resolve(NewsroomSettings::class);
        $newsroom->name = 'Gazeta Deltei';
        $newsroom->tagline = [
            'ro' => 'Știri din Delta Dunării. Publicație demonstrativă: oamenii și întâmplările sunt inventate.',
            'en' => 'News from the Danube Delta. A demonstration publication: its people and events are invented.',
        ];
        $newsroom->legal_name = 'Gazeta Deltei Media SRL (demo)';
        $newsroom->email = 'redactia@gazeta-deltei.test';
        $newsroom->phone = '+40 240 000 000';
        $newsroom->address = 'Strada Exemplului 1, Tulcea';
        $newsroom->founding_year = 2019;
        $newsroom->save();

        $editions = $this->settings;
        $main = $editions->default_locale === 'en' ? 'en' : 'ro';
        $editions->default_locale = $main;
        $editions->locales = $main === 'en' ? ['en', 'ro'] : ['ro', 'en'];
        $editions->save();

        return $main;
    }

    private function trustPages(?int $userId): int
    {
        $pages = [
            'about' => ['Despre noi', 'About us', 'Gazeta Deltei este o publicație demonstrativă creată pentru a arăta cum funcționează Newsforge. Oamenii, citatele și întâmplările din articole sunt inventate; locurile sunt doar decor.', 'Gazeta Deltei is a demo newsroom built to show how Newsforge works. The people, quotes and events in its stories are invented; the places are only the setting.'],
            'contact' => ['Contact', 'Contact', 'Ne poți scrie la redactia@gazeta-deltei.test. Pentru corecturi, folosește aceeași adresă și scrie „Corectură” în subiect.', 'Write to us at redactia@gazeta-deltei.test. For corrections, use the same address with “Correction” in the subject.'],
            'masthead' => ['Echipa', 'Our team', 'Redacția are șase oameni, care lucrează din Tulcea și din satele din Delta.', 'The newsroom has six people, working from Tulcea and the Delta villages.'],
            'ethics_policy' => ['Codul nostru etic', 'Our ethics policy', 'Verificăm fiecare informație din cel puțin două surse independente. Nu acceptăm cadouri de la cei despre care scriem. Separăm clar opinia de știre și conținutul plătit de jurnalism.', 'We check every fact with at least two independent sources. We accept no gifts from the people we cover. We keep opinion clearly apart from news, and paid content apart from journalism.'],
            'corrections_policy' => ['Cum corectăm', 'How we correct', 'Când greșim, corectăm vizibil. Corectura apare sub articol, cu data și cu ce s-a schimbat, și pe pagina de corecturi. Greșelile de tipar le reparăm fără notă.', 'When we get something wrong, we correct it openly: the correction appears under the story, with the date and what changed, and on the corrections page. Typos are fixed without a note.'],
            'ownership' => ['Proprietari și finanțare', 'Ownership and funding', 'Publicăm aici cine deține redacția și câți bani publici primim, cum cere legea europeană privind libertatea presei. Datele sunt demonstrative.', 'Here is who owns the newsroom and how much public money we receive, as European media freedom law requires. The figures are for demonstration.'],
            'accessibility' => ['Declarație de accesibilitate', 'Accessibility statement', 'Site-ul urmărește standardul WCAG 2.1, nivelul AA: se poate folosi doar cu tastatura, cu cititoare de ecran și cu textul mărit. Dacă ceva nu funcționează pentru tine, scrie-ne și îl reparăm.', 'The site follows WCAG 2.1 level AA: it works with a keyboard alone, with screen readers and with enlarged text. If something does not work for you, tell us and we will fix it.'],
            'privacy' => ['Confidențialitate', 'Privacy', 'Nu folosim cookie-uri de urmărire fără acordul tău. Nu vindem datele cititorilor.', 'We use no tracking cookies without your consent. We do not sell readers’ data.'],
            'terms' => ['Termeni de utilizare', 'Terms of use', 'Poți cita din articolele noastre cu link către sursă. Pentru republicare integrală, scrie-ne.', 'You may quote our stories with a link to the source. To republish a story in full, write to us.'],
        ];

        foreach ($pages as $role => [$ro, $en, $textRo, $textEn]) {
            $this->pages->handle(new Page, [
                'title' => ['ro' => $ro, 'en' => $en],
                'body' => ['ro' => self::document(['p:'.$textRo]), 'en' => self::document(['p:'.$textEn])],
                'trust_role' => $role,
                'is_published' => true,
            ], $userId);
        }

        return count($pages);
    }

    /** @param 'ro'|'en' $main */
    private function disclosure(string $main): void
    {
        $say = static fn (string $ro, string $en): string => $main === 'en' ? $en : $ro;
        $this->ownership->handle([
            ['kind' => 'direct', 'name' => 'Ana Lungu', 'entity' => 'person', 'country' => 'RO', 'share' => '51', 'note' => $say('redactor-șef', 'editor-in-chief')],
            ['kind' => 'direct', 'name' => $say('Asociația Prietenii Presei Locale (demo)', 'Friends of the Local Press Association (demo)'), 'entity' => 'other', 'country' => 'RO', 'share' => '49'],
            ['kind' => 'beneficial', 'name' => 'Ana Lungu', 'entity' => 'person', 'country' => 'RO', 'note' => $say('deține 51% din părțile sociale', 'holds 51% of the shares')],
        ], [
            ['year' => (string) ((int) date('Y') - 1), 'source' => 'state_advertising', 'payer' => $say('O autoritate locală (exemplu)', 'A local authority (example)'), 'amount' => '8400', 'currency' => 'RON'],
            ['year' => (string) ((int) date('Y') - 1), 'source' => 'third_country_advertising', 'payer' => null, 'amount' => '0', 'currency' => 'RON'],
            ['year' => (string) ((int) date('Y') - 2), 'source' => 'state_advertising', 'payer' => null, 'amount' => '0', 'currency' => 'RON'],
            ['year' => (string) ((int) date('Y') - 2), 'source' => 'third_country_advertising', 'payer' => null, 'amount' => '0', 'currency' => 'RON'],
        ], ['registration_number' => 'J36/0000/2019 (demo)', 'tax_id' => null, 'registry_url' => null, 'reviewed_on' => CarbonImmutable::now()->subDays(10)->toDateString()]);
    }

    /**
     * @param  array{ro: string, en: string|null}  $alt
     * @param  array{ro: string, en: string|null}|null  $caption
     */
    private function image(string $bytes, string $name, array $alt, ?array $caption): MediaItem
    {
        $path = sys_get_temp_dir().'/nf-demo-'.bin2hex(random_bytes(8)).'.jpg';
        file_put_contents($path, $bytes);
        $media = $this->upload->handle(new UploadedFile($path, $name, 'image/jpeg', null, true));
        // One credit for every edition: the main one's.
        $media->credit = self::CREDIT[$this->settings->default_locale === 'en' ? 'en' : 'ro'];

        foreach (['alt' => $alt, 'caption' => $caption ?? []] as $field => $texts) {
            foreach ($texts as $locale => $text) {
                if (is_string($text)) {
                    $media->setTranslation($field, $locale, $text);
                }
            }
        }

        $media->save();

        return $media;
    }

    /**
     * Runs a step as if it happened at a past moment (publishing dates, notes).
     *
     * @template T
     *
     * @param  Closure(): T  $step
     * @return T
     */
    private function at(CarbonImmutable $moment, Closure $step): mixed
    {
        Date::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);

        try {
            return $step();
        } finally {
            Date::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }
}
