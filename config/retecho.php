<?php

return [
    'hosted_preview' => env('VERCEL_ENV') === 'preview' && (bool) env('RETECHO_HOSTED_PREVIEW', false),
    'database_images' => (bool) env('RETECHO_DATABASE_IMAGES', false),
    'demo_catalog' => env('RETECHO_DEMO_CATALOG', false),
    'simulator' => env('RETECHO_SIMULATOR', false),
    'require_otp' => env('RETECHO_REQUIRE_OTP', false),
    'otp_test_inbox' => env('RETECHO_OTP_TEST_INBOX', false),
    'sms_endpoint' => env('SMS_ENDPOINT'),
    'sms_token' => env('SMS_API_TOKEN'),
    'payment_gateway' => env('PAYMENT_GATEWAY', 'disabled'),
    'payment_endpoint' => env('PAYMENT_ENDPOINT'),
    'payment_token' => env('PAYMENT_API_TOKEN'),
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
];
