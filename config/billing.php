<?php

return [
    'merchant' => env('BILLING_MERCHANT', 'Auracle Innovation Limited'),
    'paystack' => ['enabled' => env('PAYSTACK_ENABLED', false), 'key' => env('PAYSTACK_SECRET_KEY'), 'signing' => env('PAYSTACK_WEBHOOK_SECRET')],
    'flutterwave' => ['enabled' => env('FLUTTERWAVE_ENABLED', false), 'key' => env('FLUTTERWAVE_SECRET_KEY'), 'signing' => env('FLUTTERWAVE_SECRET_HASH')],
];
