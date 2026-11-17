<?php

declare(strict_types=1);

return [
    'scheduler' => [
        'group' => 'Demo',
        'reset' => ['label' => 'Rebuild the demo newsroom', 'help' => 'On the demo site only: wipes the database and builds Gazeta Deltei again, dated from today.'],
    ],
];
