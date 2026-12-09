<?php

/**
 * Docker Compose injects APP_ENV=local into $_SERVER. PHPUnit updates getenv
 * and $_ENV, and Laravel reads $_SERVER first, so the suite would boot as local.
 */
$testing = [
    'APP_ENV' => 'testing',
    'APP_TIMEZONE' => 'Europe/Lisbon',
    'TELEGRAM_REPORT_HOUR' => '21',
    'ALERTS_PER_PAGE' => '25',
    'APP_MAINTENANCE_DRIVER' => 'file',
    'BCRYPT_ROUNDS' => '4',
    'BROADCAST_CONNECTION' => 'null',
    'CACHE_STORE' => 'array',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
    'MAIL_MAILER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array',
    'PULSE_ENABLED' => 'false',
    'TELESCOPE_ENABLED' => 'false',
    'NIGHTWATCH_ENABLED' => 'false',
];

foreach ($testing as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

require __DIR__.'/../vendor/autoload.php';
