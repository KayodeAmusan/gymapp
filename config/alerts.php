<?php

return [
    'email' => env('MEMBER_EMAIL_ENABLED', false),
    'sms' => env('MEMBER_SMS_ENABLED', false),
    'token' => env('BULKSMS_NIGERIA_API_KEY'),
    'sender' => env('BULKSMS_NIGERIA_SENDER_ID'),
    'gateway' => env('BULKSMS_NIGERIA_GATEWAY', 'direct-refund'),
];
