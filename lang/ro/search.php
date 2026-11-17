<?php

declare(strict_types=1);

return [
    'title' => 'Căutare',
    'title_for' => 'Căutare: „:q”',
    'label' => 'Caută în arhivă',
    'submit' => 'Caută',
    'filters' => 'Filtre',
    'section' => 'Secțiune',
    'any_section' => 'Toate secțiunile',
    'author' => 'Autor',
    'any_author' => 'Toți autorii',
    'genre' => 'Tip de articol',
    'any_genre' => 'Toate tipurile',
    'period' => 'Perioadă',
    'any_time' => 'Oricând',
    'periods' => ['day' => 'Ultimele 24 de ore', 'week' => 'Ultima săptămână', 'month' => 'Ultima lună', 'year' => 'Ultimul an'],
    'apply' => 'Aplică filtrele',
    'clear' => 'Șterge filtrele',
    'sort_by' => 'Ordonează după:',
    'sort' => ['relevance' => 'Relevanță', 'newest' => 'Dată'],
    'found' => '{1} Un articol|[2,19] :count articole|[20,*] :count de articole',
    'found_for' => '{1} Un rezultat pentru „:q”|[2,19] :count rezultate pentru „:q”|[20,*] :count de rezultate pentru „:q”',
    'similar' => '{1} Nimic exact pentru „:q”. Un articol cu un titlu asemănător:|[2,19] Nimic exact pentru „:q”. :count articole cu titluri asemănătoare:|[20,*] Nimic exact pentru „:q”. :count de articole cu titluri asemănătoare:',
    'none' => 'Niciun articol nu se potrivește filtrelor.',
    'none_for' => 'Niciun rezultat pentru „:q”.',
    'empty_help' => 'Verifică ortografia, încearcă un cuvânt mai general sau mai puține cuvinte.',
    'search_everywhere' => 'Caută fără filtre',
    'scheduler' => [
        'group' => 'Căutare',
        'outbox' => ['label' => 'Actualizează căutarea cu articolele schimbate', 'help' => 'Trimite în indexul de căutare articolele publicate, editate sau retrase care n-au ajuns încă acolo (de exemplu cât timp motorul de căutare a fost oprit).'],
        'reconcile' => ['label' => 'Verifică indexul de căutare', 'help' => 'Noaptea compară indexul cu articolele publicate și retrimite ce lipsește sau e învechit (de exemplu după redenumirea unei secțiuni sau a unui autor).'],
    ],
];
