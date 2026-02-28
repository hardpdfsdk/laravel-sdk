<?php

return [
    'base_url' => env('HARDPDF_BASE_URL', 'https://api.hardpdf.com/v1'),
    'client_id' => env('HARDPDF_CLIENT_ID'),
    'client_secret' => env('HARDPDF_CLIENT_SECRET'),
    'scope' => env('HARDPDF_SCOPE'),

    'cache_token' => env('HARDPDF_CACHE_TOKEN', true),
    'cache_store' => env('HARDPDF_CACHE_STORE'),
    'cache_key' => env('HARDPDF_CACHE_KEY', 'hardpdf.access_token'),
    'token_cache_seconds' => env('HARDPDF_TOKEN_CACHE_SECONDS'),
    'token_cache_buffer' => env('HARDPDF_TOKEN_CACHE_BUFFER', 30),

    'http' => [
        'timeout' => env('HARDPDF_HTTP_TIMEOUT', 30),
        'connect_timeout' => env('HARDPDF_HTTP_CONNECT_TIMEOUT', 5),
    ],
];
