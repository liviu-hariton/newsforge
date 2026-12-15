<?php

declare(strict_types=1);

return [
    'settings' => [
        'title' => 'Fediverse',
        'section_text' => 'Accounts that people on Mastodon and other fediverse servers can follow.',
        'intro' => 'Each edition gets an account that people on Mastodon and other fediverse servers can follow. New stories appear there by themselves.',
        'switch_title' => 'Fediverse accounts',
        'enabled' => 'Publish to the fediverse',
        'enabled_help' => 'When this is off, the accounts cannot be found and nothing is sent. Followers are kept for when you switch it on again.',
        'save' => 'Save',
        'saved' => 'Fediverse settings saved.',
        'accounts_title' => 'Accounts',
        'edition' => 'Edition',
        'handle' => 'Account',
        'followers' => 'Followers',
        'posts' => 'Stories posted',
        'accounts_on' => 'Readers search for the account on their own server and follow it. Put the address on your site and in your newsletters.',
        'accounts_off' => 'These addresses work once publishing to the fediverse is on.',
        'sent_title' => 'What is sent',
        'sent' => [
            'Each new story, once, when it is first published: the headline, the standfirst and the link. Never the text.',
            'Members-only stories go out the same way: the text stays behind the paywall on your site.',
            'Stories published before the switch was on are not sent.',
            'A story you unpublish is deleted on the servers that have it.',
            'Corrections and later changes are not sent again: the link always opens the current version.',
            'Replies, boosts and likes stay on the fediverse; nothing from other servers appears on your site.',
            'Who follows is not shown publicly: only the number.',
        ],
    ],
];
