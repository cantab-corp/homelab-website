<?php

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION["csrf_token"])) $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

require_once __DIR__ . '/../src/Router.php';

require_once __DIR__ . '/../src/Controllers/Controller.php';

$router = new Router();

$router->get('/sitemap.xml', [Controller::class, 'sitemap']);
$router->get('/', [Controller::class, 'index']);
$router->get('/impressum', [Controller::class, 'impressum']);
$router->get('/datenschutz', [Controller::class, 'datenschutz']);

$router->run();