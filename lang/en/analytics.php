<?php

declare(strict_types=1);

return [
    'menu' => 'Audience',
    'title' => 'Audience',
    'intro' => 'How often stories were read, counted on our own server, without cookies and without anything about readers. Robots are not counted.',
    'period' => 'Period',
    'periods' => [1 => 'Today', 7 => '7 days', 30 => '30 days', 90 => '90 days'],
    'from' => 'From',
    'to' => 'To',
    'edition' => 'Edition',
    'all_editions' => 'All',
    'show' => 'Show',
    'by_day' => 'By day',
    'views_between' => 'views, :from – :to',
    'day' => 'Day',
    'views' => 'Views',
    'stories' => 'Most read stories',
    'story' => 'Story',
    'section' => 'Section',
    'by_section' => 'By section',
    'by_author' => 'By author',
    'name' => 'Name',
    'stories_count' => 'Stories',
    'shared' => 'A story by two authors counts for each.',
    'empty' => 'No views in this period.',
    'no_section' => 'No section',
    'gone' => 'Withdrawn story',
    'scheduler' => [
        'group' => 'Audience',
        'most_read' => ['label' => 'Most read', 'help' => 'Every 5 minutes: works out the most read stories (today and yesterday, 7 days, 30 days) for the front page blocks.'],
    ],
    'dashboard' => [
        'views' => 'Page views today',
        'yesterday' => 'Yesterday: :count',
        'last_days' => 'Page views, last :days days',
        'most_read' => 'Most read today',
        'reports' => 'Reports',
    ],
];
