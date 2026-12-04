<?php
declare(strict_types=1);

$GLOBALS['config'] = require BASE_PATH . '/config/config.php';
date_default_timezone_set($GLOBALS['config']['timezone']);

// Autoload sederhana: core -> models -> controllers
spl_autoload_register(function (string $class): void {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $file = BASE_PATH . "/app/$dir/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require BASE_PATH . '/app/core/helpers.php';

if (PHP_SAPI !== 'cli') {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_name('kmk_session');
    session_start();

    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');

    set_exception_handler(function (Throwable $e): void {
        error_log((string) $e);
        http_response_code(500);
        $debug = config('debug');
        $view = BASE_PATH . '/app/views/errors/500.php';
        require $view;
    });
}