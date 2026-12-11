<?php

declare(strict_types=1);

return [
    'scheduler' => [
        'group' => 'Demo',
        'reset' => ['label' => 'Reconstruiește redacția demonstrativă', 'help' => 'Doar pe site-ul demo: șterge baza de date și construiește din nou Gazeta Deltei, cu datele de azi.'],
    ],
    'banner' => [
        'label' => 'Demo',
        'region' => 'Despre acest demo',
        'text' => 'Gazeta Deltei este o redacție inventată. Încearcă orice: totul se șterge și se construiește din nou în fiecare noapte la 03:00.',
        'sign_in_owner' => 'Intră ca proprietar',
        'sign_in_reader' => 'Intră ca cititor',
        'open_admin' => 'Deschide administrarea',
        'open_account' => 'Contul de cititor',
        'credentials' => 'Sau scrie-le de mână',
        'owner' => 'Proprietar',
        'reader' => 'Cititor',
        'password' => 'Parolă',
    ],
    'accounts' => [
        'owner_name' => 'Proprietar demo',
        'reader_name' => 'Cititor demo',
    ],
    'locked' => 'Nu în demo: asta ar schimba ce găsește următorul vizitator (conectări, autentificarea în doi pași, credențiale sau setări comune).',
];
