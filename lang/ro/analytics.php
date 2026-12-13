<?php

declare(strict_types=1);

return [
    'menu' => 'Audiență',
    'title' => 'Audiență',
    'intro' => 'Câte citiri au avut articolele, numărate pe serverul nostru, fără cookie-uri și fără nimic despre cititori. Roboții nu se numără.',
    'period' => 'Perioada',
    'periods' => [1 => 'Azi', 7 => '7 zile', 30 => '30 de zile', 90 => '90 de zile'],
    'from' => 'De la',
    'to' => 'Până la',
    'edition' => 'Ediția',
    'all_editions' => 'Toate',
    'show' => 'Arată',
    'by_day' => 'Pe zile',
    'views_between' => 'citiri, :from – :to',
    'day' => 'Ziua',
    'views' => 'Citiri',
    'stories' => 'Cele mai citite articole',
    'story' => 'Articolul',
    'section' => 'Secțiunea',
    'by_section' => 'Pe secțiuni',
    'by_author' => 'Pe autori',
    'name' => 'Nume',
    'stories_count' => 'Articole',
    'shared' => 'Un articol cu doi autori se numără la fiecare.',
    'empty' => 'Nicio citire în această perioadă.',
    'no_section' => 'Fără secțiune',
    'gone' => 'Articol retras',
    'scheduler' => [
        'group' => 'Audiență',
        'most_read' => ['label' => 'Cele mai citite', 'help' => 'La 5 minute: calculează cele mai citite articole (azi și ieri, 7 zile, 30 de zile) pentru blocurile de pe prima pagină.'],
    ],
    'dashboard' => [
        'views' => 'Afișări azi',
        'yesterday' => 'Ieri: :count',
        'last_days' => 'Afișări, ultimele :days zile',
        'most_read' => 'Cele mai citite azi',
        'reports' => 'Rapoarte',
    ],
];
