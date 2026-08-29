<?php

return [
    'length' => (int) env('OTP_LENGTH', 6),
    'ttl_seconds' => (int) env('OTP_TTL_SECONDS', 300),
    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
    'resend_cooldown_seconds' => (int) env('OTP_RESEND_COOLDOWN_SECONDS', 60),
    'max_sends_per_destination_per_hour' => (int) env('OTP_MAX_SENDS_PER_HOUR', 3),
    'max_sends_per_ip_per_hour' => (int) env('OTP_MAX_SENDS_PER_IP_HOUR', 10),
    'prune_after_hours' => (int) env('OTP_PRUNE_AFTER_HOURS', 24),
    'sms_template' => 'Your Linkadi code is :code. It expires in :minutes minutes. Do not share this code.',
    'sms_log_message' => 'Your Linkadi verification code was sent.',
];
