<?php

declare(strict_types=1);

return [
    'title' => 'Search',
    'title_for' => 'Search: “:q”',
    'label' => 'Search the archive',
    'submit' => 'Search',
    'filters' => 'Filters',
    'section' => 'Section',
    'any_section' => 'All sections',
    'author' => 'Author',
    'any_author' => 'All authors',
    'genre' => 'Story type',
    'any_genre' => 'All types',
    'period' => 'Period',
    'any_time' => 'Any time',
    'periods' => ['day' => 'Last 24 hours', 'week' => 'Last week', 'month' => 'Last month', 'year' => 'Last year'],
    'apply' => 'Apply filters',
    'clear' => 'Clear filters',
    'sort_by' => 'Sort by:',
    'sort' => ['relevance' => 'Relevance', 'newest' => 'Date'],
    'found' => '{1} One story|[2,*] :count stories',
    'found_for' => '{1} One result for “:q”|[2,*] :count results for “:q”',
    'similar' => '{1} Nothing exact for “:q”. One story with a similar headline:|[2,*] Nothing exact for “:q”. :count stories with similar headlines:',
    'none' => 'No story matches these filters.',
    'none_for' => 'No results for “:q”.',
    'empty_help' => 'Check the spelling, try a more general word or fewer words.',
    'search_everywhere' => 'Search without filters',
    'scheduler' => [
        'group' => 'Search',
        'outbox' => ['label' => 'Bring search up to date with changed stories', 'help' => 'Sends the search index the published, edited or removed stories that have not reached it yet (for example while the search engine was down).'],
        'reconcile' => ['label' => 'Check the search index', 'help' => 'At night, compares the index with the published stories and sends again whatever is missing or stale (for example after a section or an author was renamed).'],
    ],
];
