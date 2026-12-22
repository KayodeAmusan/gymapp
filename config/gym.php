<?php

return ['duplicate_seconds' => max(1, (int) env('CHECKIN_DUPLICATE_SECONDS', 10)), 'branch' => env('GYM_BRANCH', 'Main branch'), 'currency' => env('GYM_CURRENCY', 'NGN'), 'timezone' => env('GYM_TIMEZONE', 'Africa/Lagos'), 'staff_otp' => env('STAFF_EMAIL_OTP', true)];
