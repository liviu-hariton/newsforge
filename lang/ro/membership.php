<?php

declare(strict_types=1);

return [
    'payment' => [
        'no_recurring' => 'Procesatorul de plăți nu mai poate încasa cardul salvat (nu e pornit sau nu încasează plăți recurente).',
        'description' => 'Plata :number',
        'no_card_payment' => 'Nu există o plată cu cardul încasată.',
        'refund_too_much' => 'Suma depășește ce a rămas de rambursat din plată (:left).',
        'to_bank' => 'Te trimitem la pagina securizată a băncii…',
        'to_bank_button' => 'Continuă la plată',
        'outcome' => [
            'paid' => 'Plătită',
            'awaiting' => 'În așteptare',
            'declined' => 'Refuzată',
            'cancelled' => 'Anulată',
            'not_found' => 'Negăsită la procesator',
            'unverifiable' => 'Neconfirmată',
        ],
        'amount_mismatch' => 'Procesatorul a raportat :paid, nu :asked. Verifică plata în contul procesatorului.',
        'paid_note' => 'Plată cu cardul confirmată (:driver, :reference).',
        'demo_title' => 'Plată demonstrativă',
        'demo_text' => 'Nicio sumă nu se încasează. Alege cum se termină plata.',
        'demo_pay' => 'Plătește',
        'demo_decline' => 'Refuză plata',
        'demo_note' => 'Procesatorul demonstrativ al Newsforge, pentru redacția demo și pentru încercări. Nu mișcă bani.',
        'demo_declined' => 'Banca a refuzat plata (demonstrativ).',
        'demo_steps' => [
            'credentials' => 'Procesatorul demonstrativ nu are nevoie de date de acces',
        ],
    ],
    'stripe' => [
        'fields' => [
            'secret_key' => 'Cheie secretă',
            'webhook_secret' => 'Secretul webhook-ului',
        ],
        'help' => [
            'secret_key' => 'Din Stripe, Developers → API keys: sk_test_… pentru test, sk_live_… pentru producție. Plata se face în moneda plății.',
            'webhook_secret' => 'Adaugă în Stripe, Developers → Webhooks, adresa de notificare de mai jos, cu evenimentele checkout.session.*; aici pui secretul ei (whsec_…).',
        ],
        'steps' => [
            'credentials' => 'Stripe acceptă cheia secretă',
            'webhook' => 'Secretul webhook-ului e completat; adresa de notificare de pus în Stripe',
        ],
    ],
    'payu' => [
        'fields' => [
            'pos_id' => 'ID POS',
            'client_secret' => 'Client secret (OAuth)',
        ],
        'help' => [
            'pos_id' => 'Din panoul PayU, la punctul de vânzare (POS): ID-ul POS-ului, același cu client_id pentru OAuth.',
            'client_secret' => 'Tot din detaliile POS-ului, la cheile OAuth. Plata se face în moneda plății.',
        ],
        'steps' => [
            'credentials' => 'PayU acceptă ID-ul POS și secretul',
        ],
        'auth_failed' => 'PayU nu a acceptat ID-ul POS și secretul.',
    ],
    'netopia' => [
        'fields' => [
            'api_key' => 'Cheie API',
            'pos_signature' => 'Semnătura POS',
            'base_url' => 'Adresa API',
            'public_key' => 'Cheia publică NETOPIA',
        ],
        'help' => [
            'api_key' => 'Din contul NETOPIA, Profil → Securitate. Una pentru test, alta pentru producție.',
            'pos_signature' => 'Identificatorul punctului de vânzare, de forma XXXX-XXXX-XXXX-XXXX-XXXX.',
            'base_url' => 'Pentru test: https://secure.sandbox.netopia-payments.com. Pentru producție, adresa primită de la NETOPIA după aprobare. Sumele se încasează în lei.',
            'public_key' => 'Opțional. Newsforge are cheia publică a NETOPIA; completează doar dacă NETOPIA îți dă alta.',
        ],
        'steps' => [
            'credentials' => 'Cheia API, semnătura POS și adresa API sunt completate',
            'public_key' => 'Cheia publică pentru verificarea notificărilor e validă',
            'ipn' => 'NETOPIA trimite confirmările la adresa de notificare (setată automat la fiecare plată)',
        ],
    ],
    'bpc' => [
        'fields' => [
            'username' => 'Utilizator API',
            'password' => 'Parola API',
            'base_url' => 'Adresa API',
        ],
        'help' => [
            'username' => 'Utilizatorul și parola API primite de la bancă (nu cele ale consolei).',
            'base_url_ing' => 'Adresa REST primită de la ING, alta pentru test și pentru producție. Sumele se încasează în lei.',
            'base_url_bt' => 'Adresa REST primită de la BT; pentru test, https://ecclients-sandbox.btrl.ro/payment/rest. Sumele se încasează în lei.',
        ],
        'steps' => [
            'credentials' => 'Banca acceptă utilizatorul și parola API',
            'callback' => 'Adresa de notificare, dacă banca o cere (plata se confirmă oricum la întoarcerea cititorului)',
        ],
        'unreachable' => 'banca nu a răspuns. Încearcă din nou peste câteva minute.',
    ],
    'librapay' => [
        'fields' => [
            'merchant' => 'Cod comerciant',
            'terminal' => 'Terminal',
            'key' => 'Cheie de semnare',
            'merchant_name' => 'Numele comerciantului',
            'merchant_url' => 'Adresa redacțiaui',
            'email' => 'E-mailul comerciantului',
        ],
        'help' => [
            'merchant' => 'Codul de comerciant și terminalul primite de la Libra Internet Bank.',
            'key' => 'Cheia hexazecimală primită de la bancă. Sumele se încasează în lei.',
            'merchant_name' => 'Cum le-ai declarat băncii: numele, adresa redacțiaui și e-mailul intră în semnătură.',
        ],
        'steps' => [
            'credentials' => 'Codul de comerciant, terminalul și cheia (hexazecimală) sunt completate',
            'ipn' => 'Adresa de notificare de comunicat băncii',
        ],
    ],
    'euplatesc' => [
        'fields' => [
            'merchant_id' => 'ID comerciant',
            'key' => 'Cheie de semnare',
        ],
        'help' => [
            'merchant_id' => 'Codul de comerciant primit de la EuPlătesc.',
            'key' => 'Cheia hexazecimală primită de la EuPlătesc. Sumele se încasează în lei.',
        ],
        'steps' => [
            'credentials' => 'ID-ul comerciantului și cheia (hexazecimală) sunt completate',
            'return' => 'Adresa de întoarcere de pus în panoul EuPlătesc',
            'ipn' => 'Adresa de notificare de pus în panoul EuPlătesc',
        ],
    ],
];
