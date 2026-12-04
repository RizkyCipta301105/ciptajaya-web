<?php

return [
    'secret_key' => (string) env('XENDIT_SECRET_KEY', ''),
    'webhook_token' => (string) env('XENDIT_WEBHOOK_TOKEN', ''),
    'base_url' => rtrim((string) env('XENDIT_BASE_URL', 'https://api.xendit.co'), '/'),
    'invoice_duration' => (int) env('XENDIT_INVOICE_DURATION', 86400),
];
