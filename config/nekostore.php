<?php

return [
    // Kontak resmi toko diatur dari .env agar hanya ada satu sumber data.
    'whatsapp' => env('STORE_WHATSAPP', '6282117503964'),
    'whatsapp_display' => env('STORE_WHATSAPP_DISPLAY', '6282117503964'),
    'email' => env('STORE_EMAIL', 'nekostore@gmail.com'),
    'instagram' => env('STORE_INSTAGRAM', ''),
    'tiktok' => env('STORE_TIKTOK', ''),
];
