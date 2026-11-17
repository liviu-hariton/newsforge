<?php

declare(strict_types=1);

return [
    'preferred_sources' => 'Choose us as a preferred source on Google',
    'scheduler' => [
        'group' => 'Distribution',
        'indexnow' => ['label' => 'Announce changed pages through IndexNow', 'help' => 'Every 5 minutes, sends search engines the addresses of stories published, corrected or taken down. On the live site only.'],
    ],
    'llms' => [
        'about' => ':name publishes news and analysis at :url. Every story has authors, a publishing date and, where needed, public corrections.',
        'markdown' => 'Every story also has a Markdown version: the story’s address + “.md”.',
        'sections' => 'Sections',
        'standards' => 'Editorial standards',
        'more' => 'More',
        'sitemap' => 'Sitemap',
    ],
    'settings' => [
        'title' => 'SEO and AI',
        'text' => 'Which AI crawlers may read the site, the text and data mining reservation, IndexNow.',
        'intro' => 'Search engines read the site at any time. Here you choose what AI assistants and crawlers do; robots.txt, tdmrep.json and the page headers follow.',
        'search_bots' => 'AI assistants that cite and link to the site',
        'search_bots_help' => 'ChatGPT Search, Claude, Perplexity and others: they answer with a link to the story.',
        'training_bots' => 'Crawlers that collect pages to train AI models',
        'training_bots_help' => 'GPTBot, ClaudeBot, Google-Extended, CCBot and others. Off: text and data mining rights are reserved (TDMRep), under Directive 2019/790, Art. 4(3).',
        'bots' => 'Crawlers: :names',
        'tdm_policy_url' => 'Text and data mining licensing policy',
        'tdm_policy_help' => 'Optional: the page explaining how content can be licensed for AI.',
        'indexnow' => 'Announce new and changed pages through IndexNow',
        'indexnow_help' => 'Bing, Yandex, Seznam and other engines learn at once about new, corrected or removed stories.',
        'preferred_sources' => 'Google’s “preferred source” button on stories',
        'preferred_sources_help' => 'Readers can choose the site as a preferred source in Google results.',
        'files' => 'Generated files',
        'save' => 'Save',
        'saved' => 'Settings saved.',
    ],
];
