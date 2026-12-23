<?php

declare(strict_types=1);

namespace App\Website\Content;

/**
 * The words of newsforge.eu as first published, in English (the main edition) and Romanian.
 * After the first build the site is edited in the admin like any newsroom; this is the seed.
 *
 * Blocks: "h:" a heading, "ul:" a list (items split by "|"), anything else a paragraph.
 * Links are written [label](address); "{repo}" stands for the GitHub repository.
 */
final class SiteCopy
{
    public const string MAINTAINER = 'Liviu Hariton';

    /** @var array<string, array{en: string, ro: string, description: array{en: string, ro: string}}> */
    public const array SECTIONS = [
        'how' => ['en' => 'How it works', 'ro' => 'Cum funcționează', 'description' => ['en' => 'What Newsforge does for a newsroom, one area at a time.', 'ro' => 'Ce face Newsforge pentru o redacție, pe rând, fiecare parte.']],
        'news' => ['en' => 'Project news', 'ro' => 'Noutăți', 'description' => ['en' => 'Releases and news about the Newsforge project.', 'ro' => 'Versiuni noi și vești despre proiectul Newsforge.']],
    ];

    /**
     * What the front page's drawings of the admin show: Gazeta Deltei, the invented demo newsroom
     * (docs/installation.md › The demo newsroom), in each edition's language.
     *
     * @var array{en: array{board: list<list<array{slug: string, who: string, time: string}>>, story: array{headline: string, standfirst: string, embargo: string}, live: array{headline: string, posts: list<array{time: string, text: string}>}, paywall: array{pitch: string, join: string, meter: string, read: int, free: int}, front: array{banner: string, sections: list<string>, lead: string, more: list<string>}}, ro: array{board: list<list<array{slug: string, who: string, time: string}>>, story: array{headline: string, standfirst: string, embargo: string}, live: array{headline: string, posts: list<array{time: string, text: string}>}, paywall: array{pitch: string, join: string, meter: string, read: int, free: int}, front: array{banner: string, sections: list<string>, lead: string, more: list<string>}}}
     */
    public const array DEMO = [
        'en' => [
            'board' => [
                [['slug' => 'Fishing at Sfiștofca after the ban', 'who' => '', 'time' => ''], ['slug' => 'Crișan school, a year after the repairs', 'who' => '', 'time' => '']],
                [['slug' => 'County council meeting', 'who' => 'AP', 'time' => '13:00'], ['slug' => 'Gallery: the pelicans are back', 'who' => 'RV', 'time' => '16:00']],
                [['slug' => 'The Danube rose by 40 cm', 'who' => 'IM', 'time' => '11:30'], ['slug' => 'The price of bread in Sulina', 'who' => 'DS', 'time' => '15:00']],
                [['slug' => 'Tulcea–Galați ferry, new timetable', 'who' => 'AP', 'time' => '09:40']],
            ],
            'story' => [
                'headline' => 'The Danube rose by 40 cm overnight',
                'standfirst' => 'Firefighters have begun moving people out of Mila 23 and Crișan as a precaution.',
                'embargo' => '06:00',
            ],
            'live' => [
                'headline' => 'Floods in the Danube Delta',
                'posts' => [
                    ['time' => '14:32', 'text' => 'The road to Mila 23 is closed; the ferry leaves at 16:00.'],
                    ['time' => '14:18', 'text' => 'The mayor says two shelters are opening.'],
                    ['time' => '13:51', 'text' => 'Water level at Tulcea: 4.12 m, 18 cm above the alert level.'],
                ],
            ],
            'paywall' => [
                'pitch' => 'Our members make this investigation possible.',
                'join' => 'Become a member',
                'meter' => 'You have read 3 of 5 free stories this month.',
                'read' => 3,
                'free' => 5,
            ],
            // The demo's own front page, as demo.newsforge.eu shows it (App\Support\Demo\GazetaDeltei).
            'front' => [
                'banner' => 'Gazeta Deltei is an invented newsroom.',
                'sections' => ['The Delta', 'Local', 'Environment', 'Economy', 'Politics', 'Sport'],
                'lead' => 'The Danube rose by 40 centimetres overnight on the Sulina branch',
                'more' => ['In Mila 23, people raise their houses by a metre every decade', 'Firefighters move 60 families out of Crișan as a precaution'],
            ],
        ],
        'ro' => [
            'board' => [
                [['slug' => 'Pescuitul la Sfiștofca după prohibiție', 'who' => '', 'time' => ''], ['slug' => 'Școala din Crișan, la un an după renovare', 'who' => '', 'time' => '']],
                [['slug' => 'Ședința Consiliului Județean', 'who' => 'AP', 'time' => '13:00'], ['slug' => 'Galerie: pelicanii s-au întors', 'who' => 'RV', 'time' => '16:00']],
                [['slug' => 'Apele Dunării au crescut cu 40 cm', 'who' => 'IM', 'time' => '11:30'], ['slug' => 'Prețul pâinii în Sulina', 'who' => 'DS', 'time' => '15:00']],
                [['slug' => 'Bacul Tulcea–Galați, program nou', 'who' => 'AP', 'time' => '09:40']],
            ],
            'story' => [
                'headline' => 'Apele Dunării au crescut cu 40 cm într-o noapte',
                'standfirst' => 'Pompierii au început evacuarea preventivă la Mila 23 și Crișan.',
                'embargo' => '06:00',
            ],
            'live' => [
                'headline' => 'Inundații în Delta Dunării',
                'posts' => [
                    ['time' => '14:32', 'text' => 'Drumul spre Mila 23 este închis; bacul pleacă la ora 16.'],
                    ['time' => '14:18', 'text' => 'Primarul a anunțat deschiderea a două centre de cazare.'],
                    ['time' => '13:51', 'text' => 'Cota apei la Tulcea: 4,12 m, cu 18 cm peste pragul de atenție.'],
                ],
            ],
            'paywall' => [
                'pitch' => 'Această anchetă există datorită membrilor noștri.',
                'join' => 'Devino membru',
                'meter' => 'Ai citit 3 din 5 articole gratuite luna aceasta.',
                'read' => 3,
                'free' => 5,
            ],
            // The demo's own front page, as demo.newsforge.eu/ro shows it.
            'front' => [
                'banner' => 'Gazeta Deltei este o redacție inventată.',
                'sections' => ['Delta', 'Local', 'Mediu', 'Economie', 'Politică', 'Sport'],
                'lead' => 'Apele Dunării au crescut cu 40 de centimetri într‑o noapte pe brațul Sulina', // a non-breaking hyphen keeps „într‑o” whole
                'more' => ['La Mila 23, oamenii își mută casele cu un metru mai sus în fiecare deceniu', 'Pompierii au evacuat preventiv 60 de familii din Crișan'],
            ],
        ],
    ];

    /**
     * The stories, newest last; the first is the front page's lead.
     *
     * @return list<array{key: string, section: string, genre: string, hours: int, en: array{headline: string, standfirst: string, body: list<string>}, ro: array{headline: string, standfirst: string, body: list<string>}}>
     */
    public static function stories(): array
    {
        return [
            [
                'key' => 'what-is', 'section' => 'how', 'genre' => 'explainer', 'hours' => 6,
                'en' => [
                    'headline' => 'Newsforge, explained: a newsroom system you run yourself',
                    'standfirst' => 'Open-source software for one newsroom per install: the desk, the public site and reader revenue in one application, with Europe’s rules built in.',
                    'body' => [
                        'Newsforge is publishing software for a single news agency or online newsroom. You install it on your own server, under your own domain, and it holds what the newsroom does every day: planning, writing and editing stories, publishing them, and earning from readers.',
                        'It is not a hosted service and not a platform for many publications. One install is one newsroom, with its own database, its own provider keys and its own data. The code is open under the MIT licence.',
                        'h:What is inside',
                        'ul:The newsroom: the planning board and the daily budget, desks with their own workflow, sign-off, live coverage, typed corrections and confidential tips.|The public site: fast pages rendered on the server, fronts and menus the editors arrange, and editions in more than one language.|Reader revenue: reader accounts, memberships with a metered paywall, donations, newsletters, and ads that load only after consent.|Community: comments with moderation and reports, polls, and listings for events, classifieds and jobs, which readers and, if you allow it, people without an account post on free or paid plans.',
                        'h:Who it is for',
                        'Small and medium newsrooms that want to own their publishing system rather than rent it: local and regional publications, specialist titles and news agencies. Newsforge expects a team with roles, editors who sign off, and readers who may pay.',
                        'The [documentation](/docs) covers installing, running and using it. The [source code]({repo}) is on GitHub.',
                    ],
                ],
                'ro' => [
                    'headline' => 'Newsforge, pe scurt: un sistem de redacție pe care îl găzduiești singur',
                    'standfirst' => 'Software open-source pentru o singură redacție pe instalare: redacția, site-ul public și veniturile de la cititori într-o singură aplicație, cu regulile europene incluse.',
                    'body' => [
                        'Newsforge este un software de publicare pentru o agenție de știri sau o redacție online. Îl instalezi pe serverul tău, pe domeniul tău, și cuprinde ce face redacția în fiecare zi: planificarea, scrierea și editarea articolelor, publicarea lor și veniturile de la cititori.',
                        'Nu este un serviciu găzduit și nici o platformă pentru mai multe publicații. O instalare înseamnă o redacție, cu baza ei de date, cheile ei la furnizori și datele ei. Codul este deschis, sub licența MIT.',
                        'h:Ce conține',
                        'ul:Redacția: planificarea și bugetul zilei, departamente cu fluxul lor de lucru, aprobarea, transmisiile live, corecturile marcate și ponturile confidențiale.|Site-ul public: pagini rapide generate pe server, prima pagină și meniurile aranjate de editori, ediții în mai multe limbi.|Veniturile de la cititori: conturi, abonamente cu paywall contorizat, donații, newslettere și reclame care se încarcă doar după acord.|Comunitatea: comentarii cu moderare și raportare, sondaje și anunțuri pentru evenimente, mica publicitate și locuri de muncă, pe care cititorii și, dacă permiți, cei fără cont le publică pe planuri gratuite sau cu plată.',
                        'h:Pentru cine este',
                        'Pentru redacțiile mici și mijlocii care vor să dețină sistemul cu care publică, nu să-l închirieze: publicații locale și regionale, publicații de nișă și agenții de știri. Newsforge pornește de la o echipă cu roluri, editori care aprobă și cititori care pot plăti.',
                        '[Documentația](/docs) (în engleză) explică instalarea, administrarea și folosirea lui. [Codul sursă]({repo}) este pe GitHub.',
                    ],
                ],
            ],
            [
                'key' => 'workflow', 'section' => 'how', 'genre' => 'explainer', 'hours' => 5,
                'en' => [
                    'headline' => 'How a story moves through a Newsforge newsroom',
                    'standfirst' => 'From an idea on the planning board to a published story and its corrections, every step is recorded, and every desk sets its own rules.',
                    'body' => [
                        'Work starts on the planning board: ideas, the day’s budget and assignments, each with a reporter and a deadline.',
                        'Every desk defines its own workflow: the stages a story passes through and who may move it on. Each move is logged with who made it and when. While someone edits a story, the rest of the newsroom sees who it is, and nobody overwrites anybody else’s work.',
                        'h:After publication',
                        'A change to a published story is a typed update, a correction, a clarification or an update, with a public note under the story and on the corrections page. Only typo fixes go without a note, and they are still logged.',
                        'Embargoed stories and their images stay out of reach, with no sitemap, feed or search entry, until the scheduler releases them.',
                        'More in the guides on [writing and publishing](/docs/admin/stories), [desks and workflow](/docs/admin/desks-and-workflow) and [live coverage](/docs/admin/live).',
                    ],
                ],
                'ro' => [
                    'headline' => 'Drumul unui articol printr-o redacție Newsforge',
                    'standfirst' => 'De la o idee din planificare la articolul publicat și corecturile lui, fiecare pas rămâne înregistrat, iar fiecare departament își stabilește propriile reguli.',
                    'body' => [
                        'Lucrul începe în planificare: idei, bugetul zilei și sarcini, fiecare cu un reporter și un termen.',
                        'Fiecare departament își definește fluxul de lucru: etapele prin care trece un articol și cine îl poate trimite mai departe. Fiecare pas este înregistrat, cu autorul și ora. Cât timp cineva editează un articol, restul redacției vede cine este, iar nimeni nu suprascrie munca altcuiva.',
                        'h:După publicare',
                        'O modificare la un articol publicat este o actualizare marcată (corectură, precizare sau actualizare), cu o notă publică sub articol și pe pagina de corecturi. Doar greșelile de tipar se repară fără notă, dar și ele rămân înregistrate.',
                        'Articolele sub embargo și imaginile lor rămân inaccesibile, fără sitemap, flux sau căutare, până când programatorul de sarcini le eliberează.',
                        'Mai multe în ghidurile despre [scrierea și publicarea articolelor](/docs/admin/stories), [departamente și fluxul de lucru](/docs/admin/desks-and-workflow) și [transmisiile live](/docs/admin/live).',
                    ],
                ],
            ],
            [
                'key' => 'revenue', 'section' => 'how', 'genre' => 'explainer', 'hours' => 4,
                'en' => [
                    'headline' => 'Reader revenue, from the first visit to the renewal',
                    'standfirst' => 'Accounts, memberships, a metered paywall, donations, newsletters and ads, run from the same admin as the newsroom.',
                    'body' => [
                        'Readers can create an account, sign in with Google, Facebook or X when the newsroom switches them on, follow topics and authors, and save stories for later.',
                        'Memberships have plans, renewals and invoices. The paywall is a set of rules (a meter, a registration wall, premium stories), and every place that shows a story’s text asks the same access policy: the page, the API, feeds, search snippets and newsletters.',
                        'Donations go through the same payment processors. Newsletters use double opt-in and one-click unsubscribe. Ads come from the newsroom’s own campaigns and slots, and load only after the reader consents.',
                        'Events, classifieds and jobs can bring in money too. The newsroom sets the plans for each kind, free or paid: the price, how long a listing stays up, its photos and its days at the top of the list. Members can have a better price, or post for free. The newsroom also decides who may post: only itself, readers with an account, or everyone, after confirming an e-mail address. A listing is paid for only after it is approved.',
                        'More in the guides on [memberships](/docs/admin/memberships), [card payments](/docs/admin/payments), [listings](/docs/admin/listings), [newsletters](/docs/admin/newsletters) and [ads](/docs/admin/ads).',
                    ],
                ],
                'ro' => [
                    'headline' => 'Veniturile de la cititori, de la prima vizită la reînnoire',
                    'standfirst' => 'Conturi, abonamente, paywall contorizat, donații, newslettere și reclame, administrate din același loc ca redacția.',
                    'body' => [
                        'Cititorii își pot face cont, se pot autentifica prin Google, Facebook sau X dacă redacția le activează, pot urmări subiecte și autori și pot salva articole pentru mai târziu.',
                        'Abonamentele au planuri, reînnoiri și facturi. Paywall-ul este un set de reguli (contor, înregistrare obligatorie, articole premium), iar fiecare loc care arată textul unui articol întreabă aceeași politică de acces: pagina, API-ul, fluxurile, fragmentele din căutare și newsletterele.',
                        'Donațiile trec prin aceiași procesatori de plăți. Newsletterele folosesc dublă confirmare și dezabonare dintr-un clic. Reclamele vin din campaniile și spațiile redacției și se încarcă doar după acordul cititorului.',
                        'Și evenimentele, mica publicitate și locurile de muncă pot aduce bani. Redacția stabilește planurile pentru fiecare tip, gratuite sau cu plată: prețul, cât rămâne publicat anunțul, câte fotografii are și câte zile stă în capul listei. Membrii pot avea un preț mai bun sau pot publica gratuit. Tot redacția decide cine publică: doar ea, cititorii cu cont sau oricine, după ce își confirmă adresa de e-mail. Un anunț se plătește doar după ce este aprobat.',
                        'Mai multe în ghidurile despre [abonamente](/docs/admin/memberships), [plăți cu cardul](/docs/admin/payments), [anunțuri](/docs/admin/listings), [newslettere](/docs/admin/newsletters) și [reclame](/docs/admin/ads).',
                    ],
                ],
            ],
            [
                'key' => 'found', 'section' => 'how', 'genre' => 'explainer', 'hours' => 3,
                'en' => [
                    'headline' => 'Built to be found by search engines and AI assistants',
                    'standfirst' => 'Stories reach readers through search and, more and more, through AI answers. Newsforge serves both with the same fast, well-described pages.',
                    'body' => [
                        'Every page a reader can find is rendered on the server: the text, the byline, the dates and any corrections are in the first HTML, and no script is needed to read them.',
                        'Structured data describes stories, authors, the newsroom and paywalled sections, with real values only. Sitemaps, a Google News sitemap and IndexNow tell search engines what has changed.',
                        'Each story also has a Markdown version for machines, and the site publishes an llms.txt index. A paywalled story is marked as one, and crawlers never see a different page from readers.',
                        'Addresses stay put: a changed slug leaves a permanent redirect, and lists use canonical addresses so filters do not create duplicates.',
                        'More in the guide on [SEO and AI crawlers](/docs/admin/seo-and-ai).',
                    ],
                ],
                'ro' => [
                    'headline' => 'Făcut să fie găsit de motoarele de căutare și de asistenții AI',
                    'standfirst' => 'Articolele ajung la cititori prin căutare și, tot mai des, prin răspunsurile asistenților AI. Newsforge le servește pe amândouă cu aceleași pagini rapide și bine descrise.',
                    'body' => [
                        'Fiecare pagină pe care o poate găsi un cititor este generată pe server: textul, autorul, datele și corecturile sunt în primul HTML, fără să fie nevoie de vreun script ca să fie citite.',
                        'Datele structurate descriu articolele, autorii, redacția și părțile cu plată, doar cu valori reale. Sitemap-urile, sitemap-ul Google News și IndexNow anunță motoarele de căutare ce s-a schimbat.',
                        'Fiecare articol are și o versiune Markdown pentru programe, iar site-ul publică un index llms.txt. Un articol cu plată este marcat ca atare, iar roboții nu primesc niciodată altă pagină decât cititorii.',
                        'Adresele rămân stabile: un slug schimbat lasă o redirecționare permanentă, iar listele folosesc adrese canonice, ca filtrele să nu creeze duplicate.',
                        'Mai multe în ghidul despre [SEO și roboții AI](/docs/admin/seo-and-ai).',
                    ],
                ],
            ],
            [
                'key' => 'eu-rules', 'section' => 'how', 'genre' => 'explainer', 'hours' => 2,
                'en' => [
                    'headline' => 'The EU rules Newsforge handles for you',
                    'standfirst' => 'European media, platform, AI and privacy law each ask something of a newsroom’s website. Newsforge builds the answers in from the start.',
                    'body' => [
                        'h:Media freedom (EMFA)',
                        'An ownership page lists the newsroom’s direct and beneficial owners and the public money it receives, as the European Media Freedom Act requires, kept up to date from the admin.',
                        'h:Digital services (DSA)',
                        'Every comment and listing has a report button, for readers and visitors alike. When a moderator removes something, its author receives a statement of reasons, and a transparency report counts the decisions.',
                        'h:AI Act, Article 50',
                        'Text and images published without a person reviewing them carry the EU’s AI label. Where AI helped an editor, Newsforge records the feature, the model and who reviewed the result.',
                        'h:Text and data mining',
                        'The newsroom decides which AI crawlers may read the site. The choice is published in robots.txt and as a TDM reservation, the machine-readable opt-out of the EU copyright directive.',
                        'h:Accessibility (EAA)',
                        'The public site follows WCAG 2.1 level AA and passes an automated accessibility test before every release. An accessibility statement is one of the trust pages.',
                        'h:Privacy (GDPR)',
                        'Ads and non-essential cookies load only after consent. Reading history stays off until a reader turns it on. Confidential tips are encrypted, and the tip page keeps no IP address and loads no third-party script.',
                        'More in the guides on [trust and transparency](/docs/admin/trust), [comments](/docs/admin/comments), [cookies and consent](/docs/admin/cookies-and-consent) and [AI features](/docs/admin/ai).',
                    ],
                ],
                'ro' => [
                    'headline' => 'Regulile europene de care se ocupă Newsforge',
                    'standfirst' => 'Legislația europeană despre presă, platforme, inteligența artificială și datele personale cere fiecare ceva de la site-ul unei redacții. Newsforge are răspunsurile incluse de la început.',
                    'body' => [
                        'h:Libertatea presei (EMFA)',
                        'O pagină despre proprietari arată acționarii direcți și beneficiarii reali ai redacției, precum și banii publici primiți, cum cere Regulamentul european privind libertatea mass-mediei, actualizată din administrare.',
                        'h:Serviciile digitale (DSA)',
                        'Fiecare comentariu și anunț are un buton de raportare, pentru cititori și pentru vizitatori deopotrivă. Când un moderator elimină ceva, autorul primește o expunere a motivelor, iar un raport de transparență numără deciziile.',
                        'h:Regulamentul AI, articolul 50',
                        'Textele și imaginile publicate fără ca un om să le verifice poartă eticheta AI a UE. Când AI-ul a ajutat un editor, Newsforge înregistrează funcția, modelul și cine a verificat rezultatul.',
                        'h:Extragerea de text și date',
                        'Redacția decide ce roboți AI pot citi site-ul. Alegerea este publicată în robots.txt și ca rezervare TDM, refuzul în format citibil de mașini prevăzut de directiva europeană privind drepturile de autor.',
                        'h:Accesibilitate (EAA)',
                        'Site-ul public respectă WCAG 2.1, nivelul AA, și trece un test automat de accesibilitate înaintea fiecărei versiuni. Declarația de accesibilitate este una dintre paginile de transparență.',
                        'h:Datele personale (GDPR)',
                        'Reclamele și cookie-urile neesențiale se încarcă doar după acord. Istoricul de citire rămâne oprit până când cititorul îl pornește. Ponturile confidențiale sunt criptate, iar pagina de ponturi nu păstrează adresa IP și nu încarcă scripturi externe.',
                        'Mai multe în ghidurile despre [transparență](/docs/admin/trust), [comentarii](/docs/admin/comments), [cookie-uri și acord](/docs/admin/cookies-and-consent) și [funcțiile AI](/docs/admin/ai).',
                    ],
                ],
            ],
            [
                'key' => 'site-live', 'section' => 'news', 'genre' => 'news', 'hours' => 1,
                'en' => [
                    'headline' => 'newsforge.eu now runs on Newsforge',
                    'standfirst' => 'The project’s own website is an install of Newsforge, built from the same repository as the software it describes.',
                    'body' => [
                        'The site you are reading is a Newsforge newsroom. Its stories, pages, menus and editions are edited in the Newsforge admin, and it runs the latest release of the software.',
                        'The documentation is under [/docs](/docs). It is the Markdown kept in the repository next to the code, published with each release, so the guides match the version running here.',
                        'A demo newsroom, Gazeta Deltei, has invented stories and the features switched on to try: [demo.newsforge.eu](https://demo.newsforge.eu), rebuilt every night.',
                        'Newsforge is maintained by Liviu Hariton. The code, the issues and the release notes are on [GitHub]({repo}).',
                    ],
                ],
                'ro' => [
                    'headline' => 'newsforge.eu rulează acum pe Newsforge',
                    'standfirst' => 'Site-ul proiectului este o instalare Newsforge, construită din același depozit de cod ca software-ul pe care îl prezintă.',
                    'body' => [
                        'Site-ul pe care îl citești este o redacție Newsforge. Articolele, paginile, meniurile și edițiile lui se editează în administrarea Newsforge, iar site-ul rulează cea mai nouă versiune a software-ului.',
                        'Documentația este la [/docs](/docs), în engleză. Sunt fișierele Markdown păstrate în depozit lângă cod, publicate cu fiecare versiune, așa că ghidurile se potrivesc cu versiunea care rulează aici.',
                        'O redacție demonstrativă, Gazeta Deltei, are articole inventate și funcțiile pornite ca să le poți încerca: [demo.newsforge.eu](https://demo.newsforge.eu), reconstruită în fiecare noapte.',
                        'Newsforge este întreținut de Liviu Hariton. Codul, problemele raportate și notele de versiune sunt pe [GitHub]({repo}).',
                    ],
                ],
            ],
        ];
    }

    /**
     * Standing pages: the trust pages (by role) and the project's own (by key).
     *
     * @return array<string, array{role: string|null, slug: array{en: string, ro: string}, title: array{en: string, ro: string}, body: array{en: list<string>, ro: list<string>}}>
     */
    public static function pages(): array
    {
        return [
            'features' => [
                'role' => null,
                'slug' => ['en' => 'features', 'ro' => 'functionalitati'],
                'title' => ['en' => 'Features', 'ro' => 'Funcționalități'],
                'body' => [
                    'en' => [
                        'Everything below ships in the open-source code; nothing is held back for a paid edition. Each area links to its guide.',
                        'h:Newsroom',
                        'ul:[Planning](/docs/admin/planning): ideas, the daily budget and assignments.|[Desks and workflow](/docs/admin/desks-and-workflow): stages per desk, sign-off, internal notes, who is editing.|[Stories](/docs/admin/stories): a block editor, embargoes, scheduled publishing, typed corrections.|[Live coverage](/docs/admin/live): a live console with updates readers see as they happen.|[Confidential tips](/docs/admin/tips) and [contacts](/docs/admin/contacts) that never leave the server.',
                        'h:Public site',
                        'ul:[Fronts and menus](/docs/admin/fronts) the editors arrange, and a breaking-news banner.|[Categories, tags and topics](/docs/admin/categories-and-tags), with series.|Editions in more than one language, each with its own addresses.|[Search](/docs/admin/search), on PostgreSQL, Typesense or Meilisearch.|[SEO and AI crawlers](/docs/admin/seo-and-ai): structured data, sitemaps, IndexNow, llms.txt.',
                        'h:Readers and revenue',
                        'ul:[Reader accounts](/docs/admin/reader-accounts) with follows, a reading list and opt-in history.|[Memberships](/docs/admin/memberships), a metered paywall, donations and [card payments](/docs/admin/payments).|[Newsletters](/docs/admin/newsletters) with double opt-in.|[Ads](/docs/admin/ads) from the newsroom’s own campaigns, after consent.',
                        'h:Community',
                        'ul:[Comments](/docs/admin/comments) with moderation, reports and statements of reasons.|[Polls](/docs/admin/polls) inside stories.|[Listings](/docs/admin/listings): events, classifieds and jobs, on the free and paid plans you set, from readers with an account or, if you allow it, from everyone.',
                        'h:Platform',
                        'ul:[AI features](/docs/admin/ai) on the newsroom’s own provider keys, with budgets and Article 50 records.|[A REST API and signed webhooks](/docs/admin/api).|[Importing from WordPress](/docs/admin/import), with redirects.|[Trust pages](/docs/admin/trust), the ownership disclosure and the corrections page.|[Roles and permissions](/docs/admin/users-and-roles), with two-factor sign-in for staff.',
                    ],
                    'ro' => [
                        'Tot ce urmează este în codul open-source; nimic nu este păstrat pentru o ediție cu plată. Fiecare parte are un ghid (în engleză).',
                        'h:Redacția',
                        'ul:[Planificarea](/docs/admin/planning): idei, bugetul zilei și sarcini.|[Departamente și flux de lucru](/docs/admin/desks-and-workflow): etape pe departament, aprobare, note interne, cine editează.|[Articole](/docs/admin/stories): editor pe blocuri, embargo, publicare programată, corecturi marcate.|[Transmisii live](/docs/admin/live): o consolă live, cu actualizări pe care cititorii le văd pe loc.|[Ponturi confidențiale](/docs/admin/tips) și [contacte](/docs/admin/contacts) care nu părăsesc serverul.',
                        'h:Site-ul public',
                        'ul:[Prima pagină și meniurile](/docs/admin/fronts) aranjate de editori și banda de știri de ultimă oră.|[Categorii, etichete și subiecte](/docs/admin/categories-and-tags), cu serii.|Ediții în mai multe limbi, fiecare cu adresele ei.|[Căutare](/docs/admin/search), pe PostgreSQL, Typesense sau Meilisearch.|[SEO și roboți AI](/docs/admin/seo-and-ai): date structurate, sitemap-uri, IndexNow, llms.txt.',
                        'h:Cititori și venituri',
                        'ul:[Conturi de cititor](/docs/admin/reader-accounts), cu urmăriri, listă de lectură și istoric la cerere.|[Abonamente](/docs/admin/memberships), paywall contorizat, donații și [plăți cu cardul](/docs/admin/payments).|[Newslettere](/docs/admin/newsletters) cu dublă confirmare.|[Reclame](/docs/admin/ads) din campaniile redacției, după acord.',
                        'h:Comunitatea',
                        'ul:[Comentarii](/docs/admin/comments) cu moderare, raportare și expunerea motivelor.|[Sondaje](/docs/admin/polls) în articole.|[Anunțuri](/docs/admin/listings): evenimente, mica publicitate și locuri de muncă, pe planurile gratuite și cu plată stabilite de tine, de la cititorii cu cont sau, dacă permiți, de la oricine.',
                        'h:Platforma',
                        'ul:[Funcții AI](/docs/admin/ai) pe cheile redacției, cu bugete și evidențe pentru articolul 50.|[Un API REST și webhook-uri semnate](/docs/admin/api).|[Import din WordPress](/docs/admin/import), cu redirecționări.|[Paginile de transparență](/docs/admin/trust), declarația privind proprietarii și pagina de corecturi.|[Roluri și permisiuni](/docs/admin/users-and-roles), cu autentificare în doi pași pentru redacție.',
                    ],
                ],
            ],
            'install' => [
                'role' => null,
                'slug' => ['en' => 'get-started', 'ro' => 'instalare'],
                'title' => ['en' => 'Install Newsforge', 'ro' => 'Instalează Newsforge'],
                'body' => [
                    'en' => [
                        'Newsforge runs on a Linux server you control. A small newsroom fits on a modest virtual server; search, live updates and queues run beside the application.',
                        'h:What the server needs',
                        'ul:PHP 8.5 with the usual extensions (intl, gd, pdo_pgsql, sodium and others).|PostgreSQL 16 or newer, 18 recommended.|Redis 7, for queues, cache and sessions.|nginx with PHP-FPM, and HTTPS for the site’s domain.|Node 22 and Composer 2, to build each release.',
                        'h:Getting it running',
                        'ul:Clone the repository and install the dependencies.|Create the database and its extensions.|Open the site and follow the install wizard: the newsroom’s name, languages, the first account and an empty or a demo newsroom.|Release updates with Deployer, which stops before touching the server if a quality check fails.',
                        'The full steps are in the guides on [installation](/docs/installation) and [deployment](/docs/deployment). To try it on your own computer first, see [running Newsforge locally](/docs/development/local-setup).',
                    ],
                    'ro' => [
                        'Newsforge rulează pe un server Linux pe care îl controlezi. O redacție mică încape pe un server virtual modest; căutarea, actualizările live și cozile de lucru rulează lângă aplicație.',
                        'h:Ce îi trebuie serverului',
                        'ul:PHP 8.5 cu extensiile obișnuite (intl, gd, pdo_pgsql, sodium și altele).|PostgreSQL 16 sau mai nou, recomandat 18.|Redis 7, pentru cozi, cache și sesiuni.|nginx cu PHP-FPM și HTTPS pentru domeniul site-ului.|Node 22 și Composer 2, pentru construirea fiecărei versiuni.',
                        'h:Pornirea',
                        'ul:Clonezi depozitul și instalezi dependențele.|Creezi baza de date și extensiile ei.|Deschizi site-ul și urmezi asistentul de instalare: numele redacției, limbile, primul cont și o redacție goală sau una demonstrativă.|Publici versiunile noi cu Deployer, care se oprește înainte să atingă serverul dacă o verificare de calitate eșuează.',
                        'Pașii compleți sunt în ghidurile despre [instalare](/docs/installation) și [publicare pe server](/docs/deployment) (în engleză). Ca să-l încerci întâi pe calculatorul tău, vezi [rularea locală](/docs/development/local-setup).',
                    ],
                ],
            ],
            'security' => [
                'role' => null,
                'slug' => ['en' => 'security', 'ro' => 'securitate'],
                'title' => ['en' => 'Security', 'ro' => 'Securitate'],
                'body' => [
                    'en' => [
                        'If you find a vulnerability in Newsforge, report it privately, never in a public issue, pull request or discussion.',
                        'ul:By e-mail: [security@newsforge.eu](mailto:security@newsforge.eu).|On GitHub: Report a vulnerability, on the repository’s [Security tab]({repo}/security).',
                        'Include what an attacker can do and what they need first (an account, a role, a setting), the steps that reproduce it, and the version or commit you tested. You will get an acknowledgement, then updates while the fix is prepared. We agree a disclosure date with you and credit you in the release notes, unless you would rather not be named.',
                        'h:Supported versions',
                        'Until 1.0, security fixes go to the main branch. From 1.0, the supported releases are listed in the repository’s security policy.',
                        'h:How Newsforge is built to be safe',
                        'The [security model](/docs/development/security) explains who can do what, how untrusted text is handled, how outgoing and incoming requests are checked, and the risks accepted on purpose.',
                    ],
                    'ro' => [
                        'Dacă găsești o vulnerabilitate în Newsforge, raporteaz-o privat, niciodată într-un issue, pull request sau discuție publică.',
                        'ul:Prin e-mail: [security@newsforge.eu](mailto:security@newsforge.eu).|Pe GitHub: Report a vulnerability, în [fila Security]({repo}/security) a depozitului.',
                        'Scrie ce poate face un atacator și de ce are nevoie mai întâi (un cont, un rol, o setare), pașii prin care se reproduce și versiunea sau commit-ul testat. Primești o confirmare, apoi vești cât se pregătește remedierea. Stabilim împreună data publicării și te menționăm în notele de versiune, dacă vrei.',
                        'h:Versiuni acceptate',
                        'Până la 1.0, remedierile de securitate ajung în ramura main. De la 1.0, versiunile acceptate sunt listate în politica de securitate a depozitului.',
                        'h:Cum este construit Newsforge ca să fie sigur',
                        '[Modelul de securitate](/docs/development/security) (în engleză) explică cine ce poate face, cum este tratat textul nesigur, cum sunt verificate cererile care ies și care intră și ce riscuri sunt asumate în mod deliberat.',
                    ],
                ],
            ],
            'about' => [
                'role' => 'about',
                'slug' => ['en' => 'about', 'ro' => 'despre'],
                'title' => ['en' => 'About', 'ro' => 'Despre'],
                'body' => [
                    'en' => [
                        'newsforge.eu is the website of Newsforge, open-source publishing software for one newsroom per install. The site itself runs on Newsforge.',
                        'Newsforge is maintained by Liviu Hariton. It is free software under the MIT licence; the code, the issues and the release notes are on [GitHub]({repo}).',
                        'This site publishes news about the project and explanations of what the software does. It has no advertising and no sponsors.',
                    ],
                    'ro' => [
                        'newsforge.eu este site-ul Newsforge, un software open-source de publicare pentru o singură redacție pe instalare. Site-ul rulează chiar pe Newsforge.',
                        'Newsforge este întreținut de Liviu Hariton. Este software liber, sub licența MIT; codul, problemele raportate și notele de versiune sunt pe [GitHub]({repo}).',
                        'Site-ul publică noutăți despre proiect și explicații despre ce face software-ul. Nu are reclame și nici sponsori.',
                    ],
                ],
            ],
            'contact' => [
                'role' => 'contact',
                'slug' => ['en' => 'contact', 'ro' => 'contact'],
                'title' => ['en' => 'Contact', 'ro' => 'Contact'],
                'body' => [
                    'en' => [
                        'Questions, bug reports and ideas go to the project’s [issues on GitHub]({repo}/issues), where everyone can see the answers.',
                        'Security problems are reported privately: see [Security](/security).',
                    ],
                    'ro' => [
                        'Întrebările, erorile și ideile merg în [issues pe GitHub]({repo}/issues), unde toată lumea poate vedea răspunsurile.',
                        'Problemele de securitate se raportează privat: vezi [Securitate](/ro/securitate).',
                    ],
                ],
            ],
            'privacy' => [
                'role' => 'privacy',
                'slug' => ['en' => 'privacy', 'ro' => 'confidentialitate'],
                'title' => ['en' => 'Privacy', 'ro' => 'Confidențialitate'],
                'body' => [
                    'en' => [
                        'This site loads no third-party analytics, advertising or tracking scripts, and it uses no cookies beyond the ones it needs to work.',
                        'If you create a reader account, the site keeps your e-mail address and your settings until you delete the account. If you subscribe to a newsletter, it keeps your address and the record of your consent until you unsubscribe.',
                        'The web server keeps standard access logs, which include IP addresses, for a limited time, to keep the site secure.',
                        'The *Buy me a beer* link in the footer opens buymeacoffee.com, where their privacy statement applies. This site loads nothing from there.',
                        'Newsforge is maintained by Liviu Hariton, who is responsible for this site. To ask about your data, use the [contact page](/contact).',
                    ],
                    'ro' => [
                        'Site-ul nu încarcă scripturi externe de analiză, publicitate sau urmărire și nu folosește alte cookie-uri decât cele de care are nevoie ca să funcționeze.',
                        'Dacă îți faci cont de cititor, site-ul păstrează adresa de e-mail și setările tale până îți ștergi contul. Dacă te abonezi la un newsletter, păstrează adresa și dovada acordului până te dezabonezi.',
                        'Serverul web păstrează jurnale de acces obișnuite, care includ adrese IP, pentru o perioadă limitată, pentru securitatea site-ului.',
                        'Linkul *Cumpără-mi o bere* din subsol deschide buymeacoffee.com, unde se aplică declarația lor de confidențialitate. Acest site nu încarcă nimic de acolo.',
                        'Newsforge este întreținut de Liviu Hariton, care răspunde de acest site. Pentru întrebări despre datele tale, folosește [pagina de contact](/ro/contact).',
                    ],
                ],
            ],
            'accessibility' => [
                'role' => 'accessibility',
                'slug' => ['en' => 'accessibility', 'ro' => 'accesibilitate'],
                'title' => ['en' => 'Accessibility statement', 'ro' => 'Declarație de accesibilitate'],
                'body' => [
                    'en' => [
                        'newsforge.eu aims to meet WCAG 2.1 level AA. It works with a keyboard alone, with screen readers and with enlarged text, and follows your system’s light or dark setting.',
                        'Newsforge’s public theme passes an automated accessibility test before every release. Automated tests do not catch everything: if something on this site does not work for you, tell us through the [contact page](/contact) and we will fix it.',
                    ],
                    'ro' => [
                        'newsforge.eu urmărește standardul WCAG 2.1, nivelul AA. Se poate folosi doar cu tastatura, cu cititoare de ecran și cu textul mărit și urmează tema deschisă sau închisă a sistemului tău.',
                        'Tema publică Newsforge trece un test automat de accesibilitate înaintea fiecărei versiuni. Testele automate nu prind totul: dacă ceva de pe site nu funcționează pentru tine, spune-ne prin [pagina de contact](/ro/contact) și îl reparăm.',
                    ],
                ],
            ],
        ];
    }
}
