<?php

class Controller {
    private function render($view, $vars = []) {
        extract($vars);

        ob_start();
        require __DIR__ . "/../Views/$view.php";
        $content = ob_get_clean();

        require __DIR__ . "/../Views/layout/main.php";
    }

    private function isLoggedIn(): bool
    {
        return !empty($_SESSION['oidc_authenticated']) && !empty($_SESSION['oidc_subject']);
    }

    public function sitemap() {
        require __DIR__ . "/../Views/other/sitemap.xml";
    }

    public function index() {
        if ($this->isLoggedIn()) {
            header('Location: /dashboard.php', true, 302);
            exit;
        }

        $pageTitle = 'CanTab HomeServer';
        $description = 'HomeServer Projekt von Finn und Paul';
        $css = array('index', 'hero');
        $canonical = 'https://cantab-corp.de/';
        $this->render('pages/index', compact('pageTitle', 'canonical', 'description', 'css'));
    }

    public function oidcLogin()
    {
        try {
            (new OidcService())->startLogin();
        } catch (Throwable $e) {
            http_response_code(500);
            echo 'OIDC-Anmeldung konnte nicht gestartet werden.';
        }
    }

    public function oidcCallback()
    {
        try {
            $user = (new OidcService())->handleCallback();

            session_regenerate_id(true);
            $_SESSION['oidc_authenticated'] = true;
            $_SESSION['oidc_subject'] = $user['subject'];
            $_SESSION['oidc_username'] = $user['username'];
            $_SESSION['oidc_display_name'] = $user['display_name'];
            $_SESSION['oidc_email'] = $user['email'];
            $_SESSION['oidc_groups'] = $user['groups'];
            $_SESSION['oidc_id_token'] = $user['id_token'];

            header('Location: /dashboard.php', true, 302);
            exit;
        } catch (Throwable $e) {
            unset($_SESSION['oidc_authenticated']);
            $details = preg_replace(
                '/(client_secret|access_token|refresh_token|id_token|code)=([^&\s]+)/i',
                '$1=[redacted]',
                $e->getMessage()
            );
            error_log('OIDC callback failed [' . get_class($e) . ']: ' . substr((string) $details, 0, 500));
            http_response_code(400);
            echo 'OIDC-Anmeldung fehlgeschlagen.';
        }
    }

    public function oidcLogout()
    {
        $idToken = $_SESSION['oidc_id_token'] ?? null;

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();

        try {
            (new OidcService())->logoutRedirect(is_string($idToken) ? $idToken : null);
        } catch (Throwable $e) {
            header('Location: /', true, 302);
            exit;
        }
    }

    public function dashboard()
    {
        if (!$this->isLoggedIn()) {
            header('Location: /', true, 302);
            exit;
        }

        $configFile = __DIR__ . '/../config/apps.json';
        $apps = [];
        $config = is_file($configFile) ? json_decode((string) file_get_contents($configFile), true) : null;
        if (is_array($config) && isset($config['apps']) && is_array($config['apps'])) {
            $userGroups = array_map('strval', $_SESSION['oidc_groups'] ?? []);
            foreach ($config['apps'] as $app) {
                if (!is_array($app) || !isset($app['name'], $app['description'], $app['url'], $app['groups'])) {
                    continue;
                }
                $requiredGroups = array_map('strval', (array) $app['groups']);
                if (array_intersect($userGroups, $requiredGroups)) {
                    $url = (string) $app['url'];
                    $scheme = parse_url($url, PHP_URL_SCHEME);
                    if (!in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
                        continue;
                    }
                    $apps[] = $app;
                }
            }
        }

        $pageTitle = 'Dashboard - CanTab HomeServer';
        $description = 'Persönliches CanTab-Dashboard';
        $css = array('dashboard');
        $canonical = 'https://cantab-corp.de/dashboard.php';
        $this->render('pages/dashboard', compact('pageTitle', 'canonical', 'description', 'css', 'apps'));
    }

    public function impressum() {
        $pageTitle = 'Impressum - CanTab HomeServer';
        $description = '';
        $css = array('rechtliches');
        $canonical = 'https://cantab-corp.de/impressum';
        $this->render('pages/impressum', compact('pageTitle', 'canonical', 'description', 'css'));
    }

    public function datenschutz() {
        $pageTitle = 'Datenschutzhinweise - CanTab HomeServer';
        $description = '';
        $css = array('rechtliches');
        $canonical = 'https://cantab-corp.de/datenschutz';
        $this->render('pages/datenschutz', compact('pageTitle', 'canonical', 'description', 'css'));
    }
}
