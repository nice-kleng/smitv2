<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Portal Internal PIN
    |--------------------------------------------------------------------------
    |
    | PIN untuk mengakses link internal di halaman portal publik.
    | Set via PORTAL_INTERNAL_PIN di file .env (atau lewat halaman admin;
    | nilai di database didahulukan dan disimpan sebagai hash).
    | Fallback legacy: PORTAL_EXTERNAL_PIN masih dibaca bila PIN baru kosong.
    |
    */
    'internal_pin' => env('PORTAL_INTERNAL_PIN', env('PORTAL_EXTERNAL_PIN')),
];
