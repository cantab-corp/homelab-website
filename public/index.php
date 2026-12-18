<?php

if (session_status() === PHP_SESSION_NONE) {
    $secureCookie = filter_var(getenv('SESSION_COOKIE_SECURE') ?: 'false', FILTER_VALIDATE_BOOLEAN);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Router.php';
require_once __DIR__ . '/../src/Oidc/OidcService.php';
require_once __DIR__ . '/../src/Controllers/Controller.php';

$router = new Router();

$router->get('/sitemap.xml', [Controller::class, 'sitemap']);
$router->get('/', [Controller::class, 'index']);
$router->get('/status', [Controller::class, 'status']);
$router->get('/status/check', [Controller::class, 'statusCheck']);
$router->get('/dashboard', [Controller::class, 'dashboard']);
$router->get('/dashboard.php', [Controller::class, 'dashboard']);
$router->get('/oidc/login', [Controller::class, 'oidcLogin']);
$router->get('/oidc/callback', [Controller::class, 'oidcCallback']);
$router->post('/oidc/logout', [Controller::class, 'oidcLogout']);
$router->get('/impressum', [Controller::class, 'impressum']);
$router->get('/datenschutz', [Controller::class, 'datenschutz']);

$router->run();
