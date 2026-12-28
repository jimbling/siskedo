<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Kunci publik RSA (base64 dari PEM) untuk memverifikasi manifest paket.
    | Kunci privat TIDAK disimpan di repo; hanya dipakai saat build paket.
    |--------------------------------------------------------------------------
    */
    'public_key' => env('UPDATE_PUBLIC_KEY', 'LS0tLS1CRUdJTiBQVUJMSUMgS0VZLS0tLS0KTUlJQm9qQU5CZ2txaGtpRzl3MEJBUUVGQUFPQ0FZOEFNSUlCaWdLQ0FZRUFuOUZOQ29ENmpuMkEvUFdZcTF0awpwWnRDNDZReC9EdU41TGxNbU5wdHRrNENWK3lqQWdIOVllZmtrQ3lUWHNiY1gyU0xuV1h1RFhKTi82OWZVekNZCjFXZDNGQzhXRnFMQ1d6NklqdzBwdmlGdkx3TVJobUNkR1NuNDZnMmdzdzV4RFgwQ3ZUTVpEd1hSaHZMcmZPQmkKYXI4SmJlWmh2V0xDQTliMlgxcFBMQmVISzJ3bC9sem95ZmhiTWZYblJKMmNuZjUybS9Ubm1PS2s3U29LNHQrTQpBanJKUGxCRzMzTnRpekFQZkFaTlR0MjQyR1Zxd0h3RXhuOTFidDBWbkJjdHFINlFta0MyNnpRNTRjVWZCNmxxCmpBSTRPUk5YNzFwcUxSa21yNDlnYkl0MFhmWXZ5Tk5ic2NVVXU2SzRRMUdKdGsxZHo4akVvZXcwb0xkdHlDaWUKRlBGdVRHNC9wKzRvSWRVY1ZoT3VuMFAzckdpL050azFMRzNLRDh4TDFMVG5vMDl1L1Y0WnIwWjNMNXpjS1BDaQpud2RiandKaEdoOW1sT0JaWHl6WGJFUHZGblNTdmRmR1FHQU93ZTdsMnBKU1dZVUtQcEFMdVhkVDFaNXZENm9ECkd0dk5XS1E3bmZOeHlyamIxcHlVMk0vSDlwcXVRS09VSzJTdGZxcHh3QmFuQWdNQkFBRT0KLS0tLS1FTkQgUFVCTElDIEtFWS0tLS0tCg=='),
    'private_key_path' => env('UPDATE_PRIVATE_KEY_PATH'),
    'server_url' => env('UPDATE_SERVER_URL'),

    'work_dir' => storage_path('app/private/siskedo/updates'),
    'snapshot_keep' => 3,
    'max_package_bytes' => 1024 * 1024 * 1024,
    'min_php' => '8.2.0',
    'chunk_bytes' => 512 * 1024,
    // Bersihkan potongan/paket unggahan yang terbengkalai setelah umur ini.
    'upload_ttl_hours' => 24,

];
