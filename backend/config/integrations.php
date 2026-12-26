<?php

declare(strict_types=1);

return [
    'timeout_seconds' => (int) env('INTEGRATION_HTTP_TIMEOUT', 12),
    'retry_times' => (int) env('INTEGRATION_RETRY_TIMES', 2),
    'retry_sleep_ms' => (int) env('INTEGRATION_RETRY_SLEEP_MS', 150),

    'telegram' => [
        'api_base' => (string) env('TELEGRAM_API_BASE', 'https://api.telegram.org'),
        'bot_token' => (string) env('TELEGRAM_BOT_TOKEN', ''),
        'webhook_secret' => (string) env('TELEGRAM_WEBHOOK_SECRET', ''),
    ],

    'whatsapp' => [
        'gateway_url' => (string) env('WHATSAPP_GATEWAY_URL', ''),
        'api_token' => (string) env('WHATSAPP_API_TOKEN', ''),
        'webhook_secret' => (string) env('WHATSAPP_WEBHOOK_SECRET', ''),
    ],

    'github' => [
        'api_base' => (string) env('GITHUB_API_BASE', 'https://api.github.com'),
        'token' => (string) env('GITHUB_API_TOKEN', env('GITHUB_TOKEN', '')),
        'webhook_secret' => (string) env('GITHUB_WEBHOOK_SECRET', ''),
    ],

    'gitlab' => [
        'api_base' => (string) env('GITLAB_API_BASE', 'https://gitlab.com/api/v4'),
        'token' => (string) env('GITLAB_API_TOKEN', env('GITLAB_TOKEN', '')),
        'webhook_secret' => (string) env('GITLAB_WEBHOOK_SECRET', ''),
    ],
];
