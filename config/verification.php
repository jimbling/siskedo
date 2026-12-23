<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Kunci tanda tangan dokumen (RSA-SHA256)
    |--------------------------------------------------------------------------
    | Terpisah dari kunci pembaruan aplikasi. Bisa diisi langsung (PEM atau
    | base64 PEM) lewat env, atau disimpan sebagai berkas di storage privat.
    | Bila berkas belum ada, kunci dibuat otomatis saat dokumen pertama
    | diterbitkan (bisa juga lewat `php artisan siskedo:verification:key`).
    */
    'private_key' => env('VERIFICATION_PRIVATE_KEY'),
    'public_key' => env('VERIFICATION_PUBLIC_KEY'),
    'private_key_path' => env('VERIFICATION_PRIVATE_KEY_PATH', storage_path('app/private/siskedo/keys/document-private.pem')),
    'public_key_path' => env('VERIFICATION_PUBLIC_KEY_PATH', storage_path('app/private/siskedo/keys/document-public.pem')),

    /*
    |--------------------------------------------------------------------------
    | Alamat halaman verifikasi publik (tanpa garis miring di akhir)
    |--------------------------------------------------------------------------
    | Contoh: https://sekolah.sch.id  ->  QR berisi https://sekolah.sch.id/v/{token}
    | Bila kosong, memakai URL aplikasi saat dokumen dibuat.
    */
    'public_url' => env('VERIFICATION_PUBLIC_URL'),

    'token_length' => 22,

];
