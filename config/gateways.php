<?php

return [
    /*
     * Merchant API endpoints stay server-side. Each provider supports separate
     * Sandbox and Live profiles selected from its payment settings card.
     * Existing flat endpoint environment variables remain supported as fallback.
     */
    'bkash' => [
        'sandbox' => [
            'create_endpoint' => env('BD_MFS_BKASH_SANDBOX_CREATE_ENDPOINT', ''),
            'verify_endpoint' => env('BD_MFS_BKASH_SANDBOX_VERIFY_ENDPOINT', ''),
        ],
        'live' => [
            'create_endpoint' => env('BD_MFS_BKASH_LIVE_CREATE_ENDPOINT', ''),
            'verify_endpoint' => env('BD_MFS_BKASH_LIVE_VERIFY_ENDPOINT', ''),
        ],
        'create_endpoint' => env('BD_MFS_BKASH_CREATE_ENDPOINT', ''),
        'verify_endpoint' => env('BD_MFS_BKASH_VERIFY_ENDPOINT', ''),
    ],
    'nagad' => [
        'sandbox' => [
            'create_endpoint' => env('BD_MFS_NAGAD_SANDBOX_CREATE_ENDPOINT', ''),
            'verify_endpoint' => env('BD_MFS_NAGAD_SANDBOX_VERIFY_ENDPOINT', ''),
        ],
        'live' => [
            'create_endpoint' => env('BD_MFS_NAGAD_LIVE_CREATE_ENDPOINT', ''),
            'verify_endpoint' => env('BD_MFS_NAGAD_LIVE_VERIFY_ENDPOINT', ''),
        ],
        'create_endpoint' => env('BD_MFS_NAGAD_CREATE_ENDPOINT', ''),
        'verify_endpoint' => env('BD_MFS_NAGAD_VERIFY_ENDPOINT', ''),
    ],
    'rocket' => [
        'sandbox' => [
            'create_endpoint' => env('BD_MFS_ROCKET_SANDBOX_CREATE_ENDPOINT', ''),
            'verify_endpoint' => env('BD_MFS_ROCKET_SANDBOX_VERIFY_ENDPOINT', ''),
        ],
        'live' => [
            'create_endpoint' => env('BD_MFS_ROCKET_LIVE_CREATE_ENDPOINT', ''),
            'verify_endpoint' => env('BD_MFS_ROCKET_LIVE_VERIFY_ENDPOINT', ''),
        ],
        'create_endpoint' => env('BD_MFS_ROCKET_CREATE_ENDPOINT', ''),
        'verify_endpoint' => env('BD_MFS_ROCKET_VERIFY_ENDPOINT', ''),
    ],
    'upay' => [
        'sandbox' => [
            'create_endpoint' => env('BD_MFS_UPAY_SANDBOX_CREATE_ENDPOINT', ''),
            'verify_endpoint' => env('BD_MFS_UPAY_SANDBOX_VERIFY_ENDPOINT', ''),
        ],
        'live' => [
            'create_endpoint' => env('BD_MFS_UPAY_LIVE_CREATE_ENDPOINT', ''),
            'verify_endpoint' => env('BD_MFS_UPAY_LIVE_VERIFY_ENDPOINT', ''),
        ],
        'create_endpoint' => env('BD_MFS_UPAY_CREATE_ENDPOINT', ''),
        'verify_endpoint' => env('BD_MFS_UPAY_VERIFY_ENDPOINT', ''),
    ],
];
