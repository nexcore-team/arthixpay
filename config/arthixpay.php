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

    // Nepal bank and wallet apps supported by the Fonepay QR checkout.
    'bank_apps' => [
        ['id'=>'nabil','name'=>'Nabil','app'=>'nBank by Nabil','scheme'=>'nabilfonepay','android'=>'com.f1soft.nabilmbank','ios'=>'652700251','kind'=>'deep','logo'=>'nabil'],
        ['id'=>'siddhartha','name'=>'Siddhartha','app'=>'Siddhartha BankSmartXP','scheme'=>'siddharthafonepay','android'=>'com.f1soft.banksmart.siddhartha','ios'=>'1161312612','kind'=>'deep','logo'=>'siddhartha'],
        ['id'=>'laxmi','name'=>'Laxmi Sunrise','app'=>'Laxmi Sunrise Mobile Money','scheme'=>'laxmisunrisefonepay','android'=>'com.laxmibank.mobilemoney','ios'=>'1180027824','kind'=>'deep','logo'=>'laxmisunrise'],
        ['id'=>'nimb','name'=>'NIMB','app'=>'NIMB Smart','scheme'=>'nimbfonepay','android'=>'com.f1soft.megafonebank.activities.starter','ios'=>'901814671','kind'=>'deep','logo'=>'nimb'],
        ['id'=>'citizens','name'=>'Citizens','app'=>'Citizens Smart','scheme'=>'citizensfonepay','android'=>'com.f1soft.citizensmobilebanking','ios'=>'881860234','kind'=>'deep','logo'=>'citizens'],
        ['id'=>'prabhu','name'=>'Prabhu','app'=>'Digi Prabhu','scheme'=>'prabhufonepay','android'=>'com.f1soft.kistmobilebanking.activities.main','ios'=>'921919423','kind'=>'deep','logo'=>'prabhubank'],
        ['id'=>'rbb','name'=>'RBB','app'=>'RBB Digital Sansar','scheme'=>'rbbfonepay','android'=>'com.f1soft.rastriyabanijyamobilebanking','ios'=>'881869839','kind'=>'deep','logo'=>'rbb'],
        ['id'=>'sanima','name'=>'Sanima','app'=>'Sanima Sajilo e-Banking','scheme'=>'sanimafonepay','android'=>'com.f1soft.sanimamobilebanking','ios'=>'929997212','kind'=>'deep','logo'=>'sanima'],
        ['id'=>'adbl','name'=>'ADBL','app'=>'ADBL Smart Plus','scheme'=>'adblfonepay','android'=>'com.f1soft.banksmart.adbl','ios'=>'1250774732','kind'=>'deep','logo'=>'adbl'],
        ['id'=>'everest','name'=>'Everest','app'=>'Everest Bank','scheme'=>'everestfonepay','android'=>'com.everestbankltd.mbanking','ios'=>'1421650091','kind'=>'deep','logo'=>'everest'],
        ['id'=>'kumari','name'=>'Kumari','app'=>'Kumari Bank','scheme'=>'kumarifonepay','android'=>'com.f1soft.kumarimobilebanking','ios'=>'877156241','kind'=>'deep','logo'=>'kumari'],
        ['id'=>'garima','name'=>'Garima','app'=>'Garima Bikas Bank','scheme'=>'garimafonepay','android'=>'com.f1soft.garimamobilebanking','ios'=>'1448122991','kind'=>'deep','logo'=>'garima'],
        ['id'=>'jyoti','name'=>'Jyoti Bikas','app'=>'Jyoti Bikas Bank','scheme'=>'jyotifonepay','android'=>'com.f1soft.jyotimobilebanking','ios'=>'1084692477','kind'=>'deep','logo'=>'jyotibikas'],
        ['id'=>'manjushree','name'=>'Manjushree','app'=>'Manjushree Finance','scheme'=>'manjushreefonepay','android'=>'com.f1soft.manjushreefinance','ios'=>'1465075030','kind'=>'deep','logo'=>'manjushree'],
        ['id'=>'muktinath','name'=>'Muktinath','app'=>'Muktinath Bikas Bank','scheme'=>'muktinathfonepay','android'=>'com.f1soft.muktinathmobilebanking','ios'=>'1268390320','kind'=>'deep','logo'=>'muktinath'],
        ['id'=>'shineresunga','name'=>'Shine Resunga','app'=>'Shine Resunga Bank','scheme'=>'shineresungafonepay','android'=>'com.f1soft.shineresungamobilebanking','ios'=>'955306740','kind'=>'deep','logo'=>'shineresunga'],
        ['id'=>'kamanasewa','name'=>'Kamana Sewa','app'=>'Kamana Sewa Bikas Bank','scheme'=>'kamanasewafonepay','android'=>'com.f1soft.kaskimobilebanking','ios'=>'1222527168','kind'=>'deep','logo'=>'kamanasewa'],
        ['id'=>'machhapuchchhre','name'=>'Machhapuchchhre','app'=>'Machhapuchchhre Bank','scheme'=>'machhapuchchhrefonepay','android'=>'com.f1soft.machmobilebanking.activities.main','ios'=>'652696290','kind'=>'deep','logo'=>'machhapuchchhre'],
        ['id'=>'mahalaxmi','name'=>'Mahalaxmi','app'=>'Mahalaxmi Bikas Bank','scheme'=>'mahalaxmifonepay','android'=>'com.f1soft.mallikamobilebanking','ios'=>'1073029190','kind'=>'deep','logo'=>'mahalaxmi'],
        ['id'=>'fonepay','name'=>'Fonepay','app'=>'Fonepay App','scheme'=>'fonepayapp','android'=>'com.fonepay','ios'=>'1478083267','kind'=>'deep','logo'=>'fonepay'],
        ['id'=>'esewa','name'=>'eSewa','app'=>'eSewa','scheme'=>'esewa','android'=>'com.f1soft.esewa','ios'=>'614370939','kind'=>'scan','logo'=>'esewa'],
        ['id'=>'khalti','name'=>'Khalti','app'=>'Khalti','scheme'=>'khaltipay','applink'=>'https://khalti.com/go/?t=scan','android'=>'com.khalti','ios'=>'1263400741','kind'=>'scan','logo'=>'khalti'],
        ['id'=>'globalime','name'=>'Global IME','app'=>'Global IME Smart','scheme'=>'','android'=>'com.swifttechnology.globalsmart','ios'=>'1565283667','kind'=>'scan','logo'=>'globalime'],
        ['id'=>'nicasia','name'=>'NIC Asia','app'=>'NIC Asia Mobile','scheme'=>'','android'=>'com.f1soft.nicasiamobilebanking','ios'=>'670919765','kind'=>'scan','logo'=>'nicasia'],
        ['id'=>'nmb','name'=>'NMB','app'=>'NMB Mobile','scheme'=>'','android'=>'com.nmb.mobile','ios'=>'1497419967','kind'=>'scan','logo'=>'nmb'],
        ['id'=>'himalayan','name'=>'Himalayan','app'=>'Himalayan Bank','scheme'=>'','android'=>'com.himalayanbank.himbplus','ios'=>'6753976366','kind'=>'scan','logo'=>'himalayan'],
    ],

    // Platform operators who can open /admin. Comma-separated emails in .env.
    'admin_emails' => array_values(array_filter(array_map('trim', explode(',', strtolower((string) env('ARTHIXPAY_ADMIN_EMAILS', '')))))),

    // Minutes a test payment stays open.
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

    'fonepay' => [
        'portal_base' => env('ARTHIXPAY_FONEPAY_PORTAL_BASE', 'https://corporate-kong.fonepay.com/corporate'),
        'timeout' => (int) env('ARTHIXPAY_FONEPAY_TIMEOUT', 20),
        'qr_timeout_minutes' => (int) env('ARTHIXPAY_FONEPAY_QR_TIMEOUT', 10),
    ],

    'gateway_fields' => [
        // Fonepay connects with a FoneBiz login (username + password), no API key.
        'fonepay' => [
            'fonebiz_username' => ['label' => 'FoneBiz username', 'noun' => 'FoneBiz username', 'secret' => false],
            'fonebiz_password' => ['label' => 'FoneBiz password', 'noun' => 'FoneBiz password', 'secret' => true],
            'merchant_id' => ['label' => 'Merchant ID (optional)', 'noun' => 'merchant ID', 'secret' => false, 'optional' => true],
        ],
        'dynamic_qr' => [
            'fonebiz_username' => ['label' => 'FoneBiz username', 'noun' => 'FoneBiz username', 'secret' => false],
            'fonebiz_password' => ['label' => 'FoneBiz password', 'noun' => 'FoneBiz password', 'secret' => true],
            'merchant_id' => ['label' => 'Merchant ID (optional)', 'noun' => 'merchant ID', 'secret' => false, 'optional' => true],
        ],
        'default' => [
            'merchant_username' => ['label' => 'Merchant username', 'noun' => 'merchant username', 'secret' => false],
            'merchant_password' => ['label' => 'Merchant password', 'noun' => 'password', 'secret' => true],
        ],
        'bank' => [
            'api_key' => ['label' => 'Enter API key', 'noun' => 'API key', 'secret' => true],
            'secret_key' => ['label' => 'Enter secret key', 'noun' => 'secret key', 'secret' => true],
        ],
    ],

    'channels' => [
        'fonepay' => [
            'name' => 'Fonepay',
            'text' => 'Pay from a bank app that supports Fonepay',
            'icon' => 'phone',
            'logo' => 'fonepay',
            'status' => 'live',
            'verify' => true, // connects with a merchant ID and password, checked automatically
        ],
        'dynamic_qr' => [
            'name' => 'Fonebizz By Fonepay',
            'text' => 'A new QR with the amount for each order',
            'icon' => 'qr',
            'logo' => 'fonebizz',
            'status' => 'live',
            'verify' => true,
        ],
        'esewa' => [
            'name' => 'eSewa',
            'text' => 'Wallet payments from eSewa users',
            'icon' => 'wallet',
            'logo' => 'esewa', // a file in public/img/providers, shown instead of the icon
            'status' => 'soon',
        ],
        'khalti' => [
            'name' => 'Khalti',
            'text' => 'Wallet payments from Khalti users',
            'icon' => 'wallet',
            'logo' => 'khalti',
            'status' => 'soon',
        ],
        'bank' => [
            'name' => 'Bank payments',
            'text' => 'Payments made from a bank account',
            'icon' => 'bank',
            'status' => 'live',
        ],
    ],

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
            'status' => 'live',
        ],
        'checkout' => [
            'name' => 'Hosted & Custom Checkout',
            'text' => 'Use our payment page or your own',
            'icon' => 'window',
            'status' => 'live',
        ],
        'webhooks' => [
            'name' => 'Webhooks',
            'text' => 'Payment results sent to your server',
            'icon' => 'webhook',
            'status' => 'live',
        ],
        'dashboard' => [
            'name' => 'Merchant dashboard',
            'text' => 'See and search your payments',
            'icon' => 'list',
            'status' => 'live',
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
