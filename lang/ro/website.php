<?php

declare(strict_types=1);

// newsforge.eu, site-ul proiectului (App\Website).
return [
    'footer' => [
        'beer_note' => 'Newsforge e gratuit și open source. Dacă îi scutește redacției tale ceva muncă:',
        'beer' => 'Cumpără-mi o bere',
    ],
    'docs' => [
        'title' => 'Documentație',
        'guides' => 'Toate ghidurile',
        'overview' => 'Prezentare',
        'source' => 'Modifică pagina pe GitHub',
        'on_this_page' => 'Pe această pagină',
        'copy' => 'Copiază',
        'copied' => 'Copiat',
    ],

    // Prima pagină (App\Website\Http\WebsiteHome). Ghidurile sunt în engleză; „features” este slug-ul paginii.
    'home' => [
        'description' => 'Newsforge este un software open-source de publicare pentru o singură redacție pe instalare: planificare, editare, publicare și venituri de la cititori într-o singură aplicație, cu regulile europene incluse.',
        'features' => 'functionalitati',

        'hero' => [
            'words' => ['Planifici', 'Editezi', 'Publici', 'Câștigi'],
            'lede' => 'Newsforge este un software open-source care ține o redacție întreagă pe serverul tău, de la planificarea de dimineață până la cititorul care devine membru.',
            'install' => 'Ghidul de instalare',
            'install_href' => '/ro/instalare',
            'demo' => 'Încearcă demo-ul',
            'source' => 'Codul sursă pe GitHub',
            'facts' => ['Licența MIT', 'Găzduit de tine, o redacție pe instalare', 'Laravel și PostgreSQL'],
        ],

        'board' => [
            'label' => 'Planificare · joi',
            'caption' => 'Planificarea Gazetei Deltei, redacția demonstrativă. Articolele și oamenii ei sunt inventați.',
            'columns' => ['Idei', 'Alocate', 'În lucru', 'Predate'],
        ],

        'pillars' => [
            'title' => 'O singură aplicație pentru toată redacția',
            'items' => [
                ['title' => 'Planifici', 'text' => 'Idei, bugetul zilei și sarcini, fiecare cu un reporter și un termen.', 'link' => 'Ghidul planificării', 'href' => '/docs/admin/planning'],
                ['title' => 'Editezi împreună', 'text' => 'Departamente cu etapele și aprobările lor. Toată lumea vede cine editează, iar nimeni nu suprascrie munca altcuiva.', 'link' => 'Departamente și flux de lucru', 'href' => '/docs/admin/desks-and-workflow'],
                ['title' => 'Publici', 'text' => 'Prima pagină aranjată de editori, transmisii live, corecturi marcate și ediții în mai multe limbi.', 'link' => 'Publicarea articolelor', 'href' => '/docs/admin/stories'],
                ['title' => 'Câștigi', 'text' => 'Conturi de cititor, abonamente cu paywall contorizat, donații, anunțuri plătite, newslettere și reclame doar după acord.', 'link' => 'Abonamente', 'href' => '/docs/admin/memberships'],
            ],
        ],

        'editor' => [
            'title' => 'Un editor făcut pentru termenul de predare',
            'text' => 'Reporterii scriu pe blocuri, editorii văd cine lucrează la articol și nimic nu apare pe site fără aprobarea stabilită de departament.',
            'points' => [
                'Cine editează, vizibil pentru toată redacția, pe loc',
                'Fiecare salvare păstrată ca versiune, cu modificările marcate cuvânt cu cuvânt',
                'Textele și imaginile sub embargo, inaccesibile până când programatorul le eliberează',
                'Sugestii AI pe care un om le acceptă sau le respinge, înregistrate pe fiecare câmp',
            ],
            'link' => 'Scrierea și publicarea articolelor',
            'href' => '/docs/admin/stories',
            'ui' => ['editing' => 'Ioana M. editează', 'signoff' => 'Aprobare', 'signoff_state' => '1 din 2', 'embargo' => 'Embargo până la', 'ai' => '3 sugestii AI', 'accept' => 'Acceptă', 'reject' => 'Respinge', 'desk' => 'Departament', 'desk_name' => 'Delta'],
        ],

        'live' => [
            'title' => 'Știri de ultimă oră care nu-i împing pe cititori',
            'text' => 'Transmisia live se actualizează pe loc. Postările noi așteaptă în spatele unui buton discret, ca nimeni să nu piardă rândul la jumătatea unei fraze.',
            'points' => [
                'Un rezumat, momentele-cheie și o postare fixată de redacție',
                'Marcaj LiveBlogPosting pentru motoarele de căutare',
                'O consolă făcută pentru postat repede, din redacție sau de pe teren',
            ],
            'link' => 'Transmisii live',
            'href' => '/docs/admin/live',
            'ui' => ['live' => 'Live', 'count' => '48 de actualizări', 'new' => '3 actualizări noi'],
        ],

        'revenue' => [
            'title' => 'Venituri de la cititori, fără o platformă care să ia comision',
            'text' => 'Contor, înregistrare obligatorie și articole premium, stabilite ca reguli. Textul cu plată nu ajunge într-o pagină, un flux sau în API fără acces.',
            'points' => [
                'Planuri, reînnoiri, plăți eșuate și renunțare',
                'Donații prin aceiași procesatori de plăți',
                'Planuri gratuite și cu plată pentru evenimente, mica publicitate și locuri de muncă, cu preț mai bun pentru membri, dacă vrei',
                'Newslettere cu dublă confirmare și dezabonare dintr-un clic',
            ],
            'link' => 'Abonamente și paywall',
            'href' => '/docs/admin/memberships',
            'ui' => ['monthly' => 'Lunar', 'yearly' => 'Anual'],
        ],

        'demo' => [
            'title' => 'Încearcă-l pe Gazeta Deltei',
            'text' => 'Gazeta Deltei este un ziar inventat din Delta Dunării, care rulează cea mai nouă versiune Newsforge cu funcțiile pornite. Citește-l sau intră în redacția lui ca proprietar și schimbă ce vrei: totul se construiește din nou în fiecare noapte la 03:00.',
            'paper' => [
                'title' => 'Ziarul',
                'text' => 'Prima pagină, articole, relatări live, paywall-ul, anunțuri și comentarii, în engleză și română. Intră cu contul de cititor ca să salvezi, să urmărești și să comentezi.',
                'link' => 'Deschide Gazeta Deltei',
            ],
            'newsroom' => [
                'title' => 'Redacția',
                'text' => 'Administrarea, ca proprietar: planificarea, editorul de articole, departamentele, abonamentele și setările.',
                'link' => 'Deschide administrarea',
            ],
            'owner' => 'Proprietar',
            'reader' => 'Cititor',
            'password' => 'Parolă',
            'one_click' => 'Pe demo, o bandă în partea de sus te conectează cu un clic.',
            'caption' => 'Prima pagină a Gazetei Deltei, redacția demonstrativă. Articolele și oamenii ei sunt inventați.',
        ],

        'newsrooms' => [
            'title' => 'Pentru redacții',
            'text' => 'Fără taxe de licență și fără nimeni între tine și cititori. Numele și sigla ta sunt pe fiecare pagină; Newsforge apare o singură dată, în subsol, și îl poți ascunde.',
            'points' => [
                'Treci de pe WordPress cu importul inclus, cu tot cu redirecționări',
                'Roluri, permisiuni și autentificare în doi pași pentru redacție',
                'Pagini de transparență, declarația privind proprietarii și pagina publică de corecturi',
            ],
            'link' => 'Toate funcționalitățile',
        ],

        'developers' => [
            'title' => 'Pentru programatori',
            'text' => 'Un monolit Laravel modular: un modul pentru fiecare parte, fiecare serviciu extern în spatele unui contract de driver și un API REST declarat o dată și documentat automat.',
            'points' => [
                'Drivere pentru căutare, stocare, e-mail, plăți și AI, fiecare cu o variantă de test',
                'Un API REST cu chei limitate și webhook-uri semnate',
                'Analiză statică, teste și o verificare de accesibilitate înaintea fiecărei versiuni',
            ],
            'link' => 'Ghidurile pentru programatori (în engleză)',
            'href' => '/docs/development/local-setup',
            'code_label' => 'Instalarea din linia de comandă',
        ],

        'eu' => [
            'title' => 'Regulile europene, incluse',
            'text' => 'Nu este consultanță juridică, dar instrumentele pe care le va cere juristul redacției sunt deja acolo.',
            'items' => [
                ['name' => 'EMFA', 'text' => 'O pagină cu acționarii direcți, beneficiarii reali și banii publici primiți.'],
                ['name' => 'DSA', 'text' => 'Buton de raportare la fiecare comentariu și anunț, expunerea motivelor și raport de transparență.'],
                ['name' => 'Regulamentul AI, art. 50', 'text' => 'Eticheta UE pe ce publică AI-ul fără verificare; funcția, modelul și cine a verificat, pentru rest.'],
                ['name' => 'TDM', 'text' => 'Redacția alege ce roboți AI pot citi site-ul, publicat în robots.txt și ca rezervare TDM.'],
                ['name' => 'EAA', 'text' => 'Un site public care respectă WCAG 2.1 AA și este testat înaintea fiecărei versiuni.'],
                ['name' => 'GDPR', 'text' => 'Fără reclame sau cookie-uri neesențiale înainte de acord; istoricul de citire rămâne oprit până îl pornește cititorul.'],
            ],
            'link' => 'Ghidul transparenței (în engleză)',
            'href' => '/docs/admin/trust',
        ],

        'news' => [
            'title' => 'Din proiect',
        ],

        'close' => [
            'title' => 'Pornește-ți redacția pe el',
            'text' => 'Newsforge se instalează pe un server Linux cu PHP, PostgreSQL și Redis, din browser sau din linia de comandă. Încearcă-l întâi pe Gazeta Deltei, redacția demonstrativă.',
        ],
    ],
];
