<?php

return [
    'profiles' => [
        'neo' => [
            'api_key' => env('SABPAISA_NEO_API_KEY'),
            'merchant' => env('SABPAISA_NEO_MERCHANT'),
            'secret_key' => env('SABPAISA_NEO_SECRET_KEY'),
        ],

        'zrow' => [
            'api_key' => env('SABPAISA_ZROW_API_KEY'),
            'merchant' => env('SABPAISA_ZROW_MERCHANT'),
            'secret_key' => env('SABPAISA_ZROW_SECRET_KEY'),
        ],
    ],
];