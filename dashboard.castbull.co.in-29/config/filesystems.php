<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application. Just store away!
    |
    */

    'default' => env('FILESYSTEM_DRIVER', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many filesystem "disks" as you wish, and you
    | may even configure multiple disks of the same driver. Defaults have
    | been setup for each driver as an example of the required options.
    |
    | Supported Drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
        ],

        'public' => [
            'driver' => 'local',
            'root' => public_path('images/'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
        ],

        'payment-proofs' => [
            'driver' => 'local',
            'root' => env('PAYMENT_PROOF_PATH', env('APP_ENV') === 'local'
                ? base_path('../castbull.co.in-28/storage/app/private/payment-proofs')
                : storage_path('app/private/payment-proofs')),
        ],

        'legacy-payment-proofs' => [
            'driver' => 'local',
            'root' => public_path('uploads/proof'),
        ],

        'legacy-website-payment-proofs' => [
            'driver' => 'local',
            'root' => env('LEGACY_PAYMENT_PROOF_PATH'),
        ],

        'website-bulk-artwork' => [
            'driver' => 'local',
            'root' => env('BULK_ARTWORK_PATH', env('APP_ENV') === 'local'
                ? base_path('../castbull.co.in-28/storage/app/public/bulk_orders')
                : public_path('uploads/bulk_orders')),
        ],

        'order-artwork' => [
            'driver' => 'local',
            'root' => env('ORDER_ASSET_PATH', public_path('uploads')),
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
