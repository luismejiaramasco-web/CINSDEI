<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
        'vision_model' => env('GROQ_VISION_MODEL'),
    ],

    'facturacion' => [
        'url' => env('FACTURACION_URL', 'https://facturacion.cinsdei.com'),
        'local_url' => env('FACTURACION_LOCAL_URL'),
        'local_port' => (int) env('FACTURACION_LOCAL_PORT', 8081),
    ],

    'finkok' => [
        'username' => env('FINKOK_USERNAME'),
        'password' => env('FINKOK_PASSWORD'),
        'environment' => env('FINKOK_ENVIRONMENT', 'sandbox'),
    ],

    'onlyoffice' => [
        'url' => rtrim((string) env('ONLYOFFICE_URL', ''), '/'),
        'internal_url' => rtrim((string) env('ONLYOFFICE_INTERNAL_URL', ''), '/'),
        'jwt_secret' => (string) env('ONLYOFFICE_JWT_SECRET', ''),
        'app_url' => rtrim((string) env('ONLYOFFICE_APP_URL', env('APP_URL', '')), '/'),
    ],

    'sat_bot' => [
        'python' => env('SAT_BOT_PYTHON', base_path('scripts/sat_bot/.venv/bin/python')),
        'script' => base_path('scripts/sat_bot/download_sat_docs.py'),
        'retries' => (int) env('SAT_BOT_RETRIES', 3),
        'timeout' => (int) env('SAT_BOT_TIMEOUT', 300),
    ],

];
