<?php

return [
    'whatsapp' => env('STORE_WHATSAPP', '6281234567890'),
    'whatsapp_display' => env('STORE_WHATSAPP_DISPLAY', 'WhatsApp Admin'),
    'email' => env('STORE_EMAIL', 'admin@example.com'),
    'instagram' => env('STORE_INSTAGRAM', ''),
    'tiktok' => env('STORE_TIKTOK', ''),
    'payment_instructions' => env(
        'PAYMENT_INSTRUCTIONS',
        'Transfer bank atau e-wallet sesuai konfirmasi admin. Cantumkan kode order pada berita transfer.'
    ),

    // Lokasi penyimpanan privat untuk bukti pembayaran (disk 'local' -> storage/app/private/payment-proofs).
    'payment_proof_disk' => 'local',
    'payment_proof_directory' => 'payment-proofs',

    // Enam metode pembayaran manual (nomor/nama penerima diisi melalui .env, jangan hardcode kredensial).
    'payment_methods' => [
        'qris' => [
            'name' => 'QRIS',
            'label' => 'QRIS (Semua E-Wallet & Mobile Banking)',
            'type' => 'qris',
            'instructions' => env(
                'PAYMENT_QRIS_INSTRUCTIONS',
                'Scan QRIS resmi toko sesuai nominal total pesanan, lalu unggah bukti pembayaran untuk diverifikasi admin.'
            ),
            'account_number' => env('PAYMENT_QRIS_MERCHANT_ID', ''),
            'account_name' => env('PAYMENT_QRIS_MERCHANT_NAME', ''),
            'qris_image' => env('PAYMENT_QRIS_IMAGE', ''),
            'enabled' => filter_var(env('PAYMENT_QRIS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        ],
        'dana' => [
            'name' => 'DANA',
            'label' => 'DANA (E-Wallet)',
            'type' => 'ewallet',
            'instructions' => env(
                'PAYMENT_DANA_INSTRUCTIONS',
                'Transfer ke akun DANA resmi toko sesuai nominal total pesanan dan cantumkan kode order, lalu unggah bukti transfer.'
            ),
            'account_number' => env('PAYMENT_DANA_NUMBER', ''),
            'account_name' => env('PAYMENT_DANA_NAME', ''),
            'enabled' => filter_var(env('PAYMENT_DANA_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        ],
        'shopeepay' => [
            'name' => 'ShopeePay',
            'label' => 'ShopeePay (E-Wallet)',
            'type' => 'ewallet',
            'instructions' => env(
                'PAYMENT_SHOPEEPAY_INSTRUCTIONS',
                'Transfer ke akun ShopeePay resmi toko sesuai nominal total pesanan dan cantumkan kode order, lalu unggah bukti transfer.'
            ),
            'account_number' => env('PAYMENT_SHOPEEPAY_NUMBER', ''),
            'account_name' => env('PAYMENT_SHOPEEPAY_NAME', ''),
            'enabled' => filter_var(env('PAYMENT_SHOPEEPAY_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        ],
        'gopay' => [
            'name' => 'GoPay',
            'label' => 'GoPay (E-Wallet)',
            'type' => 'ewallet',
            'instructions' => env(
                'PAYMENT_GOPAY_INSTRUCTIONS',
                'Transfer ke akun GoPay resmi toko sesuai nominal total pesanan dan cantumkan kode order, lalu unggah bukti transfer.'
            ),
            'account_number' => env('PAYMENT_GOPAY_NUMBER', ''),
            'account_name' => env('PAYMENT_GOPAY_NAME', ''),
            'enabled' => filter_var(env('PAYMENT_GOPAY_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        ],
        'bank_jago' => [
            'name' => 'Bank Jago',
            'label' => 'Transfer Bank Jago',
            'type' => 'bank',
            'instructions' => env(
                'PAYMENT_JAGO_INSTRUCTIONS',
                'Transfer ke rekening Bank Jago resmi toko sesuai nominal total pesanan dan cantumkan kode order, lalu unggah bukti transfer.'
            ),
            'account_number' => env('PAYMENT_JAGO_NUMBER', ''),
            'account_name' => env('PAYMENT_JAGO_NAME', ''),
            'enabled' => filter_var(env('PAYMENT_JAGO_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        ],
        'seabank' => [
            'name' => 'SeaBank',
            'label' => 'Transfer SeaBank',
            'type' => 'bank',
            'instructions' => env(
                'PAYMENT_SEABANK_INSTRUCTIONS',
                'Transfer ke rekening SeaBank resmi toko sesuai nominal total pesanan dan cantumkan kode order, lalu unggah bukti transfer.'
            ),
            'account_number' => env('PAYMENT_SEABANK_NUMBER', ''),
            'account_name' => env('PAYMENT_SEABANK_NAME', ''),
            'enabled' => filter_var(env('PAYMENT_SEABANK_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],
];
