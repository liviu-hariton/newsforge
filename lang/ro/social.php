<?php

declare(strict_types=1);

return [
    'panel' => [
        'title' => 'Conturi sociale',
        'posted' => 'Postat :time',
        'view' => 'vezi',
        'sending' => 'Se trimite…',
        'removed' => 'Șters când articolul a fost retras',
        'failed' => 'Nepostat.',
        'will_post' => 'Se postează singur la publicare',
        'manual' => 'Nu se postează singur: folosiți Postează acum după publicare',
        'post_now' => 'Postează acum',
        'try_again' => 'Încearcă din nou',
        'text' => 'Textul postării',
        'text_help' => 'Lăsați gol pentru a posta titlul. Linkul și previzualizarea lui se adaugă.',
        'queued' => 'Postarea pleacă.',
        'already' => 'Articolul e deja postat acolo.',
    ],
    'integration' => [
        'auto' => 'Postează singur articolele noi',
        'auto_help' => 'Fiecare articol pleacă o singură dată, la prima publicare, cu titlul lui. Oprit: editorii folosesc Postează acum în editor.',
        'editions' => 'Ediții',
        'editions_help' => 'Edițiile pentru care e contul, separate prin virgulă (de exemplu ro, en). Gol: ediția principală.',
        'server' => 'Adresa serverului',
        'server_help' => 'Adresa serverului contului, de exemplu https://mastodon.social.',
        'access_token' => 'Token de acces',
        'mastodon_token_help' => 'Pe server: Preferințe → Dezvoltare → Aplicație nouă, cu permisiunea write:statuses; copiați „Your access token”.',
        'handle' => 'Numele contului',
        'handle_help' => 'De exemplu redactia.bsky.social sau domeniul propriu.',
        'app_password' => 'Parolă de aplicație',
        'app_password_help' => 'În Bluesky: Setări → Confidențialitate și securitate → Parole de aplicație. Niciodată parola contului.',
        'service' => 'Server (opțional)',
        'service_help' => 'Doar pentru un cont găzduit în afara Bluesky: adresa serverului lui.',
        'page_id' => 'ID-ul paginii',
        'page_token' => 'Token de acces al paginii',
        'page_token_help' => 'Un token de pagină de lungă durată cu permisiunea pages_manage_posts, dintr-o aplicație Meta conectată la pagină.',
        'api_key' => 'Cheie API',
        'api_secret' => 'Secretul cheii API',
        'access_secret' => 'Secretul tokenului de acces',
        'x_help' => 'Din portalul de dezvoltatori X: aplicația are nevoie de permisiunea Read and write; generați tokenul și secretul după ce o setați.',
    ],
    'steps' => [
        'account' => 'Conectarea la cont',
    ],
    'errors' => [
        'server' => 'Adresa serverului trebuie să înceapă cu https:// și să fie pe internetul public.',
        'page' => 'ID-ul paginii este un număr.',
        'not_live' => 'Articolul nu este publicat.',
        'account_off' => 'Contul e oprit în Setări → Integrări.',
    ],
];
