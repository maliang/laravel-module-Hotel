<?php
return [
    'models' => [
        'merchant' => env('HOTEL_MERCHANT_MODEL', \Modules\Commerce\Models\Merchant::class),
    ],
    'fields' => [
        'merchant' => [
            'name' => 'name',
            'display' => 'name',
        ],
    ],
    'features' => [
        'multi_merchant' => true,
    ],
];
