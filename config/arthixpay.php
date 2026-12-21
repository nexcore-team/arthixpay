<?php

/*
|--------------------------------------------------------------------------
| ARTHIXPAY website content
|--------------------------------------------------------------------------
|
| Status values:
|   live  the feature works in production today
|   beta  approved merchants can use it
|   soon  planned or still being built
|
| Set a feature to "beta" or "soon" if businesses cannot use it yet. The labels, hero note and FAQ follow it.
|
*/

return [

    'api_base' => env('ARTHIXPAY_API_BASE', 'https://api.arthixpay.com/v1'),

    // Platform operators who can open /admin. Comma-separated emails in .env.
    'admin_emails' => array_values(array_filter(array_map('trim', explode(',', strtolower((string) env('ARTHIXPAY_ADMIN_EMAILS', '')))))),

    // Provider integrations remain disabled until official merchant APIs are approved and configured.
    'payment_expiry_minutes' => (int) env('PAYMENT_EXPIRY_MINUTES', 10),

    // Shows a draft notice beside the API examples. Set to false when /docs matches your real API.
    'docs_draft' => true,

    'contact' => [
        'inbox' => env('ARTHIXPAY_CONTACT_INBOX'),
        'email' => env('ARTHIXPAY_PUBLIC_EMAIL'),
        'phone' => env('ARTHIXPAY_PUBLIC_PHONE'),
        'whatsapp' => env('ARTHIXPAY_WHATSAPP', ''),
        'topics' => [
            'access' => 'Test keys and access',
            'pricing' => 'Pricing',
            'integration' => 'Help with an integration',
            'other' => 'Something else',
        ],
    ],

    // Provider cards are visible in the preview, but no live provider is enabled.
    'channels' => [
        'fonepay' => ['name' => 'Fonepay', 'text' => 'Official merchant API integration planned', 'icon' => 'phone', 'logo' => 'fonepay', 'status' => 'soon'],
        'dynamic_qr' => ['name' => 'Fonepay Dynamic QR', 'text' => 'Official merchant API integration planned', 'icon' => 'qr', 'logo' => 'fonebizz', 'status' => 'soon'],
        'esewa' => ['name' => 'eSewa', 'text' => 'Official merchant API integration planned', 'icon' => 'wallet', 'logo' => 'esewa', 'status' => 'soon'],
        'khalti' => ['name' => 'Khalti', 'text' => 'Official merchant API integration planned', 'icon' => 'wallet', 'logo' => 'khalti', 'status' => 'soon'],
        'bank' => ['name' => 'Bank payments', 'text' => 'Bank integration planned', 'icon' => 'bank', 'status' => 'soon'],
    ],

    // No merchant portal passwords or bank-app credentials are collected in this preview.

    /*
    | Wallets and banks in the moving strip under the payment channels.
    | "logo" is a file name in public/img/providers, without ".webp".
    | List only wallets and banks that customers can really use.
    */
    'providers' => [
        // Wallets
        ['name' => 'eSewa', 'logo' => 'esewa'],
        ['name' => 'Khalti Digital Wallet', 'logo' => 'khalti'],
        ['name' => 'IME Pay', 'logo' => 'imepay'],
        ['name' => 'Prabhu Pay', 'logo' => 'prabhupay'],
        ['name' => 'Fonepay', 'logo' => 'fonepay'],

        // Banks
        ['name' => 'Nabil Bank', 'logo' => 'nabil'],
        ['name' => 'NIC Asia Bank', 'logo' => 'nicasia'],
        ['name' => 'Global IME Bank', 'logo' => 'globalime'],
        ['name' => 'Siddhartha Bank', 'logo' => 'siddhartha'],
        ['name' => 'Sanima Bank', 'logo' => 'sanima'],
        ['name' => 'NMB Bank', 'logo' => 'nmb'],
        ['name' => 'Laxmi Sunrise Bank', 'logo' => 'laxmisunrise'],
        ['name' => 'Himalayan Bank', 'logo' => 'himalayan'],
        ['name' => 'Kumari Bank', 'logo' => 'kumari'],
        ['name' => 'Citizens Bank International', 'logo' => 'citizens'],
        ['name' => 'Prabhu Bank', 'logo' => 'prabhubank'],
        ['name' => 'Everest Bank', 'logo' => 'everest'],
        ['name' => 'Standard Chartered Bank Nepal', 'logo' => 'standardchartered'],
        ['name' => 'Nepal Investment Mega Bank', 'logo' => 'nimb'],
        ['name' => 'Agricultural Development Bank', 'logo' => 'adbl'],
        ['name' => 'Rastriya Banijya Bank', 'logo' => 'rbb'],
        ['name' => 'Nepal Bank', 'logo' => 'nepalbank'],
        ['name' => 'Prime Commercial Bank', 'logo' => 'prime'],
    ],

    // How businesses connect. The status shows on the product cards, not in the tools list.
    'tools' => [
        'rest_api' => [
            'name' => 'REST API',
            'text' => 'Create and check payments',
            'icon' => 'code',
            'status' => 'soon',
        ],
        'checkout' => [
            'name' => 'Hosted & Custom Checkout',
            'text' => 'Use our payment page or your own',
            'icon' => 'window',
            'status' => 'soon',
        ],
        'webhooks' => [
            'name' => 'Webhooks',
            'text' => 'Payment results sent to your server',
            'icon' => 'webhook',
            'status' => 'soon',
        ],
        'dashboard' => [
            'name' => 'Merchant dashboard',
            'text' => 'See and search your payments',
            'icon' => 'list',
            'status' => 'soon',
        ],
    ],

    'use_cases' => [
        [
            'name' => 'Online stores',
            'text' => 'Add a payment step to your checkout and update the order when the payment is confirmed.',
            'icon' => 'store',
        ],
        [
            'name' => 'Schools and colleges',
            'text' => 'Collect admission, monthly and exam fees with a reference for each student.',
            'icon' => 'school',
        ],
        [
            'name' => 'Travel and trekking',
            'text' => 'Take a deposit for a tour, ticket or room before you hold the booking.',
            'icon' => 'mountain',
        ],
        [
            'name' => 'Apps and subscriptions',
            'text' => 'Open access to a plan, course or download after your server gets the result.',
            'icon' => 'app',
        ],
        [
            'name' => 'Restaurants and delivery',
            'text' => 'Show a QR for the exact bill at the table, at the counter or at the door.',
            'icon' => 'food-delivery',
        ],
        [
            'name' => 'Agencies and software teams',
            'text' => 'Use the same integration for each client project instead of starting again.',
            'icon' => 'briefcase',
        ],
    ],

    // "monthly" and "limit" are in rupees and are used in the dashboard. "unit" is the small line under the price. One plan can be "featured".
    'plans' => [
        [
            'id' => 'pay-as-you-go',
            'monthly' => 0,
            'fee_percent' => 0.6, // taken from the wallet on each successful live payment
            'limit' => null,
            'name' => 'Pay as you go',
            'price' => '0.6%',
            'unit' => 'for each successful payment',
            'features' => [
                'No monthly fee',
                'Hosted checkout and QR API',
                'Signed webhooks',
            ],
            'button' => 'Start free',
            'topic' => 'access',
            'featured' => false,
        ],
        [
            'id' => 'starter',
            'monthly' => 1499,
            'fee_percent' => 0,
            'limit' => 500000,
            'name' => 'Starter',
            'price' => 'Rs 1,499',
            'unit' => 'per month, no % fee, up to Rs 5 lakh',
            'features' => [
                'Everything in Pay as you go',
                'Webhook log and resend',
                'Email support',
            ],
            'button' => 'Start free',
            'topic' => 'access',
            'featured' => false,
        ],
        [
            'id' => 'growth',
            'monthly' => 2999,
            'fee_percent' => 0,
            'limit' => 2000000,
            'name' => 'Growth',
            'price' => 'Rs 2,999',
            'unit' => 'per month, no % fee, up to Rs 20 lakh',
            'features' => [
                'Everything in Starter',
                'Multiple Fonepay accounts',
                'Priority support',
            ],
            'button' => 'Start free',
            'topic' => 'access',
            'featured' => true,
        ],
        [
            'id' => 'scale',
            'monthly' => 7999,
            'fee_percent' => 0,
            'limit' => 5000000,
            'name' => 'Scale',
            'price' => 'Rs 7,999',
            'unit' => 'per month, no % fee, up to Rs 50 lakh',
            'features' => [
                'Everything in Growth',
                'Our highest monthly limit',
                'Help planning your setup',
            ],
            'button' => 'Start free',
            'topic' => 'access',
            'featured' => false,
        ],
    ],

    // The first question, about channels, is written from the statuses above.
    'faqs' => [
        [
            'question' => 'What do I need to get started?',
            'answer' => 'A website, app or system that can make web requests, and a short message telling us about your business. Some payment channels also need a merchant account with that provider. We will tell you which ones apply to you.',
        ],
        [
            'question' => 'Do I need a developer?',
            'answer' => 'Yes, for the first setup. Hosted checkout needs the least work: your server creates a payment and sends the customer to a link. Using the REST API to build your own payment page takes more time.',
        ],
        [
            'question' => 'How will I know that a payment is complete?',
            'answer' => 'Your server receives a webhook when the status changes. You can also ask the API for the status at any time. Do not treat a customer screenshot or a return to your website as proof of payment.',
        ],
        [
            'question' => 'Where does the money go?',
            'answer' => 'That depends on the payment channel and the merchant agreement behind it. We will confirm the settlement account and timing for each channel with you in writing before you take a live payment.',
        ],
        [
            'question' => 'How much does it cost?',
            'answer' => ':plan_costs', // written from the current plans (see Catalog::faqs)
        ],
    ],

];
