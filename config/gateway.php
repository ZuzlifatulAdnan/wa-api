<?php

return [
    // Base URL of the Node.js (Baileys) gateway service.
    'url' => env('GATEWAY_URL', 'http://localhost:3001'),

    // Shared secret — MUST match GATEWAY_SECRET in gateway/.env
    'secret' => env('GATEWAY_SECRET', 'change-this-secret'),

    // Default country code used to normalise numbers that start with 0 (62 = ID).
    'default_country_code' => env('DEFAULT_COUNTRY_CODE', '62'),

    // Optional secret used to sign outgoing webhook deliveries with HMAC-SHA256
    // (header: X-WA-Signature: sha256=<hex>). Leave empty to disable signing.
    'webhook_secret' => env('WEBHOOK_SECRET', ''),
];
