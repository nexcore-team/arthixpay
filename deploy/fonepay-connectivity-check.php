<?php

// Temporary, credential-free production connectivity probe.
if (! extension_loaded('curl')) {
    fwrite(STDERR, "fonepay_connectivity_probe curl_unavailable\n");
    exit(0);
}

$handle = curl_init('https://corporate-kong.fonepay.com/corporate/auth/authentication/email-lookup');
curl_setopt_array($handle, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => '{}',
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 8,
]);
curl_exec($handle);
$result = [
    'http_status' => curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
    'curl_errno' => curl_errno($handle),
    'connect_ms' => (int) round(curl_getinfo($handle, CURLINFO_CONNECT_TIME) * 1000),
    'total_ms' => (int) round(curl_getinfo($handle, CURLINFO_TOTAL_TIME) * 1000),
];
curl_close($handle);
fwrite(STDERR, 'fonepay_connectivity_probe '.json_encode($result)."\n");
