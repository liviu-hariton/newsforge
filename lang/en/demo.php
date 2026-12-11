<?php

declare(strict_types=1);

return [
    'scheduler' => [
        'group' => 'Demo',
        'reset' => ['label' => 'Rebuild the demo newsroom', 'help' => 'On the demo site only: wipes the database and builds Gazeta Deltei again, dated from today.'],
    ],
    'banner' => [
        'label' => 'Demo',
        'region' => 'About this demo',
        'text' => 'Gazeta Deltei is an invented newsroom. Try anything: it is all wiped and built again every night at 03:00.',
        'sign_in_owner' => 'Sign in as owner',
        'sign_in_reader' => 'Sign in as reader',
        'open_admin' => 'Open the admin',
        'open_account' => 'Your reader account',
        'credentials' => 'Or type them in',
        'owner' => 'Owner',
        'reader' => 'Reader',
        'password' => 'Password',
    ],
    'accounts' => [
        'owner_name' => 'Demo owner',
        'reader_name' => 'Demo reader',
    ],
    'locked' => 'Not in the demo: this would change what the next visitor finds (sign-ins, two-factor, credentials or shared settings).',
];
