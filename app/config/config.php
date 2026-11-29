<?php
// Konfigurasi terpusat. Nilai dapat dioverride lewat environment variable.
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'sippses',
        'user' => getenv('DB_USER') ?: 'sippses',
        'pass' => getenv('DB_PASS') ?: 'sippses',
    ],
    'python' => [
        'bin' => getenv('PYTHON_BIN') ?: 'python3',
        'script' => dirname(__DIR__, 2) . '/python/calculate_eligibility.py',
    ],
    'eligibility' => [
        'threshold' => (float) (getenv('ELIGIBILITY_THRESHOLD') ?: 70),
    ],
];
