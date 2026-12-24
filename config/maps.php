<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Google Maps API Key
    |--------------------------------------------------------------------------
    |
    | google_api_key    : dipakai di browser (Maps JavaScript API).
    | google_server_key : dipakai di server (Geocoding API & Routes API).
    |                     Kosongkan GOOGLE_MAPS_SERVER_KEY bila memakai satu key.
    |
    */

    'google_api_key' => env('GOOGLE_MAPS_API_KEY', ''),

    'google_server_key' => env('GOOGLE_MAPS_SERVER_KEY') ?: env('GOOGLE_MAPS_API_KEY', ''),

    // Lama koordinat disimpan di cache (hari).
    'cache_days' => 30,

    /*
    |--------------------------------------------------------------------------
    | Koordinat manual
    |--------------------------------------------------------------------------
    |
    | Isi hanya bila titik hasil Google kurang tepat. Kuncinya nama showroom,
    | persis seperti di ontologi. Baris siap-tempel dibuat di /koordinat-helper.
    |
    */

    'known_coordinates' => [
        // 'NAMA SHOWROOM' => ['lat' => 3.5921374, 'lng' => 98.6765372],
    ],

];
