<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'name' => Env::get('APP_NAME', 'ChatForge AI'),
    'env' => Env::get('APP_ENV', 'local'),
    'debug' => Env::getBool('APP_DEBUG', false),
    'url' => rtrim(Env::get('APP_URL', 'http://127.0.0.1:8080'), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'UTC'),
    'session' => [
        'name' => Env::get('SESSION_NAME', 'chatforge_session'),
        'lifetime' => Env::getInt('SESSION_LIFETIME', 7200),
        'secure' => Env::getBool('SESSION_SECURE', false),
    ],
    'security' => [
        'login_max_attempts' => Env::getInt('LOGIN_MAX_ATTEMPTS', 5),
        'login_lockout_minutes' => Env::getInt('LOGIN_LOCKOUT_MINUTES', 15),
    ],
];
