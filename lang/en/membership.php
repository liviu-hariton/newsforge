<?php

declare(strict_types=1);

return [
    'payment' => [
        'no_recurring' => 'The payment processor can no longer charge the saved card (it is off or takes no recurring payments).',
        'description' => 'Order :number',
        'no_card_payment' => 'The payment has no card payment that went through.',
        'refund_too_much' => 'The amount is more than is left to refund of the payment (:left).',
        'to_bank' => 'Taking you to the bank\'s secure page…',
        'to_bank_button' => 'Continue to payment',
        'outcome' => [
            'paid' => 'Paid',
            'awaiting' => 'Awaiting',
            'declined' => 'Declined',
            'cancelled' => 'Cancelled',
            'not_found' => 'Unknown to the processor',
            'unverifiable' => 'Unconfirmed',
        ],
        'amount_mismatch' => 'The processor reported :paid, not :asked. Check the payment in the processor\'s account.',
        'paid_note' => 'Card payment confirmed (:driver, :reference).',
        'demo_title' => 'Demo payment',
        'demo_text' => 'No money is taken. Choose how the payment ends.',
        'demo_pay' => 'Pay',
        'demo_decline' => 'Decline the payment',
        'demo_note' => 'Newsforge\'s demo processor, for the demo newsroom and for trying things out.',
        'demo_declined' => 'The bank declined the payment (demo).',
        'demo_steps' => [
            'credentials' => 'The demo processor needs no credentials',
        ],
    ],
    'stripe' => [
        'fields' => [
            'secret_key' => 'Secret key',
            'webhook_secret' => 'Webhook signing secret',
        ],
        'help' => [
            'secret_key' => 'From Stripe, Developers → API keys: sk_test_… for testing, sk_live_… for production. Charged in the payment\'s currency.',
            'webhook_secret' => 'Add the notification address below in Stripe, Developers → Webhooks, with the checkout.session.* events; put its secret (whsec_…) here.',
        ],
        'steps' => [
            'credentials' => 'Stripe accepts the secret key',
            'webhook' => 'The webhook secret is filled in; the notification address to add in Stripe',
        ],
    ],
    'payu' => [
        'fields' => [
            'pos_id' => 'POS ID',
            'client_secret' => 'Client secret (OAuth)',
        ],
        'help' => [
            'pos_id' => 'From the PayU panel, at the point of sale (POS): its ID, the same as the OAuth client_id.',
            'client_secret' => 'Also in the POS details, under the OAuth keys. Charged in the payment\'s currency.',
        ],
        'steps' => [
            'credentials' => 'PayU accepts the POS ID and secret',
        ],
        'auth_failed' => 'PayU did not accept the POS ID and secret.',
    ],
    'netopia' => [
        'fields' => [
            'api_key' => 'API key',
            'pos_signature' => 'POS signature',
            'base_url' => 'API address',
            'public_key' => 'NETOPIA public key',
        ],
        'help' => [
            'api_key' => 'From the NETOPIA account, Profile → Security. One for testing, another for production.',
            'pos_signature' => 'The point of sale identifier, like XXXX-XXXX-XXXX-XXXX-XXXX.',
            'base_url' => 'For testing: https://secure.sandbox.netopia-payments.com. For production, the address NETOPIA gives you once approved. Amounts are charged in RON.',
            'public_key' => 'Optional. Newsforge has NETOPIA\'s public key; fill this only if NETOPIA gives you another.',
        ],
        'steps' => [
            'credentials' => 'The API key, POS signature and API address are filled in',
            'public_key' => 'The public key that verifies notifications is valid',
            'ipn' => 'NETOPIA sends confirmations to the notification address (set on every payment)',
        ],
    ],
    'bpc' => [
        'fields' => [
            'username' => 'API user',
            'password' => 'API password',
            'base_url' => 'API address',
        ],
        'help' => [
            'username' => 'The API user and password the bank gave you (not the console ones).',
            'base_url_ing' => 'The REST address ING gave you, one for testing and one for production. Charged in lei.',
            'base_url_bt' => 'The REST address BT gave you; for testing, https://ecclients-sandbox.btrl.ro/payment/rest. Charged in lei.',
        ],
        'steps' => [
            'credentials' => 'The bank accepts the API user and password',
            'callback' => 'The notification address, if the bank asks for one (the payment is confirmed on the reader\'s return anyway)',
        ],
        'unreachable' => 'the bank did not answer. Try again in a few minutes.',
    ],
    'librapay' => [
        'fields' => [
            'merchant' => 'Merchant code',
            'terminal' => 'Terminal',
            'key' => 'Signing key',
            'merchant_name' => 'Merchant name',
            'merchant_url' => 'Shop address',
            'email' => 'Merchant e-mail',
        ],
        'help' => [
            'merchant' => 'The merchant code and terminal Libra Internet Bank gave you.',
            'key' => 'The hexadecimal key the bank gave you. Charged in lei.',
            'merchant_name' => 'As declared to the bank: the name, newsroom address and e-mail are part of the signature.',
        ],
        'steps' => [
            'credentials' => 'The merchant code, terminal and (hexadecimal) key are filled in',
            'ipn' => 'The notification address to give the bank',
        ],
    ],
    'euplatesc' => [
        'fields' => [
            'merchant_id' => 'Merchant ID',
            'key' => 'Signing key',
        ],
        'help' => [
            'merchant_id' => 'The merchant code EuPlătesc gave you.',
            'key' => 'The hexadecimal key EuPlătesc gave you. Charged in lei.',
        ],
        'steps' => [
            'credentials' => 'The merchant ID and the (hexadecimal) key are filled in',
            'return' => 'The return address to set in the EuPlătesc panel',
            'ipn' => 'The notification address to set in the EuPlătesc panel',
        ],
    ],
];
