<?php

declare(strict_types=1);

return [
    'preferred_sources' => 'Alege-ne ca sursă preferată în Google',
    'scheduler' => [
        'group' => 'Distribuție',
        'indexnow' => ['label' => 'Anunță paginile schimbate prin IndexNow', 'help' => 'La 5 minute trimite motoarelor de căutare adresele articolelor publicate, corectate sau retrase. Doar pe site-ul public.'],
    ],
    'llms' => [
        'about' => ':name publică știri și analize la :url. Fiecare articol are autori, dată de publicare și, când e cazul, corecturi publice.',
        'markdown' => 'Orice articol are și o versiune Markdown: adresa articolului + „.md”.',
        'sections' => 'Secțiuni',
        'standards' => 'Standarde editoriale',
        'more' => 'Mai mult',
        'sitemap' => 'Harta site-ului',
    ],
    'settings' => [
        'title' => 'SEO și AI',
        'text' => 'Ce roboți AI pot citi site-ul, rezervarea drepturilor de text și data mining, IndexNow.',
        'intro' => 'Motoarele de căutare citesc site-ul oricând. Aici alegi ce fac asistenții și roboții AI, iar fișierele robots.txt, tdmrep.json și antetele paginilor urmează alegerea.',
        'search_bots' => 'Asistenții AI care citează și trimit link spre site',
        'search_bots_help' => 'ChatGPT Search, Claude, Perplexity și alții: răspund cu un link spre articol.',
        'training_bots' => 'Roboții care colectează pagini pentru antrenarea modelelor AI',
        'training_bots_help' => 'GPTBot, ClaudeBot, Google-Extended, CCBot și alții. Oprit: drepturile de text și data mining sunt rezervate (TDMRep), conform Directivei 2019/790, art. 4(3).',
        'bots' => 'Roboți: :names',
        'tdm_policy_url' => 'Politica de licențiere pentru text și data mining',
        'tdm_policy_help' => 'Opțional: pagina unde explici cum se poate licenția conținutul pentru AI.',
        'indexnow' => 'Anunță paginile noi și schimbate prin IndexNow',
        'indexnow_help' => 'Bing, Yandex, Seznam și alte motoare află imediat de articolele noi, corectate sau retrase.',
        'preferred_sources' => 'Butonul „sursă preferată” Google pe articole',
        'preferred_sources_help' => 'Cititorii pot alege site-ul ca sursă preferată în rezultatele Google.',
        'files' => 'Fișiere generate',
        'save' => 'Salvează',
        'saved' => 'Setările au fost salvate.',
    ],
];
