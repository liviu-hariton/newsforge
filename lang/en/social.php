<?php

declare(strict_types=1);

return [
    'panel' => [
        'title' => 'Social accounts',
        'posted' => 'Posted :time',
        'view' => 'view',
        'sending' => 'Sending…',
        'removed' => 'Taken down when the story was unpublished',
        'failed' => 'Not posted.',
        'will_post' => 'Posts by itself when the story is published',
        'manual' => 'Not posted by itself: use Post now once the story is published',
        'post_now' => 'Post now',
        'try_again' => 'Try again',
        'text' => 'Text for the post',
        'text_help' => 'Leave it empty to post the headline. The link and its preview card are added.',
        'queued' => 'The post is on its way.',
        'already' => 'The story is already posted there.',
    ],
    'integration' => [
        'auto' => 'Post new stories by themselves',
        'auto_help' => 'Each story goes out once, when it is first published, with its headline. Off: editors use Post now in the story editor.',
        'editions' => 'Editions',
        'editions_help' => 'Which editions this account is for, separated by commas (for example ro, en). Empty: the main edition.',
        'server' => 'Server address',
        'server_help' => 'The address of the account’s server, for example https://mastodon.social.',
        'access_token' => 'Access token',
        'mastodon_token_help' => 'On the server: Preferences → Development → New application, with the write:statuses permission; copy “Your access token”.',
        'handle' => 'Handle',
        'handle_help' => 'For example newsroom.bsky.social or your own domain.',
        'app_password' => 'App password',
        'app_password_help' => 'In Bluesky: Settings → Privacy and security → App passwords. Never the account password.',
        'service' => 'Server (optional)',
        'service_help' => 'Only for an account hosted outside Bluesky: the address of its server.',
        'page_id' => 'Page ID',
        'page_token' => 'Page access token',
        'page_token_help' => 'A long-lived Page access token with the pages_manage_posts permission, from a Meta app the Page has connected.',
        'api_key' => 'API key',
        'api_secret' => 'API key secret',
        'access_secret' => 'Access token secret',
        'x_help' => 'From the X developer portal: the app needs Read and write permission; generate the access token and secret after setting it.',
    ],
    'steps' => [
        'account' => 'Signing in to the account',
    ],
    'errors' => [
        'server' => 'The server address must start with https:// and be on the public internet.',
        'page' => 'The Page ID is a number.',
        'not_live' => 'The story is not published.',
        'account_off' => 'The account is switched off in Settings → Integrations.',
    ],
];
