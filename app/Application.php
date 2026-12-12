<?php

namespace app;

use app\router\WebRouter;
use Dotenv\Dotenv;

class Application {
    public function run(): void {
        $this->loadEnvironment();
        $this->configureErrorReporting();
        $this->startSession();

        (new WebRouter())->dispatch();
    }

    private function loadEnvironment(): void {
        $root = dirname(__DIR__);
        $dotenvPath = is_file($root . '/public/.env') ? $root . '/public' : $root;
        Dotenv::createImmutable($dotenvPath)->load();
    }

    private function configureErrorReporting(): void {
        $isLocal = ($_ENV['APP_ENV'] ?? 'production') === 'local';
        ini_set('display_errors', $isLocal ? '1' : '0');
        ini_set('display_startup_errors', $isLocal ? '1' : '0');
        error_reporting($isLocal ? E_ALL : 0);
    }

    private function startSession(): void {
        ini_set('session.use_strict_mode', '1');
        $cookie = session_get_cookie_params();
        $secure = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
        session_set_cookie_params([
            'lifetime' => $cookie['lifetime'],
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
}
