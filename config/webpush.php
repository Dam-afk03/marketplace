<?php

return [
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@kuronestore.local'),
        'public_key' => env('VAPID_PUBLIC_KEY', ''),
        'private_key' => env('VAPID_PRIVATE_KEY', ''),
    ],

    // Di lingkungan production, push notification hanya dikirim jika aplikasi dan endpoint memakai HTTPS.
    'require_https_in_production' => true,

    'ttl' => (int) env('WEBPUSH_TTL', 86400),
];
