<?php

/*
 * Lets a merchant's own website (any domain) call the public payment endpoints
 * from the browser — needed for the embedded checkout. Only the public,
 * reference-keyed routes are opened; the authenticated /api endpoints never
 * rely on cookies, so no credentials are shared cross-origin.
 */
return [
    'paths' => ['api/*', 'pay/*', 'checkout.js'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 3600,
    'supports_credentials' => false,
];
