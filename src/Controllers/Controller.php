<?php

class Controller {
    private function render($view, $vars = []) {
        extract($vars);

        ob_start();
        require __DIR__ . "/../Views/$view.php";
        $content = ob_get_clean();

        require __DIR__ . "/../Views/layout/main.php";
    }

    public static function isLoggedIn(): bool
    {
        return !empty($_SESSION['oidc_authenticated']) && !empty($_SESSION['oidc_subject']);
    }

    public function sitemap() {
        require __DIR__ . "/../Views/other/sitemap.xml";
    }

    public function index() {
        if ($this->isLoggedIn()) {
            header('Location: /home', true, 302);
            exit;
        }

        // APPLICATIONS
        // Config auslesen
        $configFile = __DIR__ . '/../config/apps.json';
        $config = is_file($configFile) ? json_decode((string) file_get_contents($configFile), true) : null;
        $apps = is_array($config) && isset($config['apps']) && is_array($config['apps']) ? ($config['apps'] ?? []): [];

        $pageTitle = 'CanTab HomeServer';
        $description = 'HomeServer Projekt von Finn und Paul';
        $css = array('index', 'hero');
        $canonical = 'https://cantab-corp.de/';
        $this->render('pages/index', compact('pageTitle', 'canonical', 'description', 'css', 'apps'));
    }

    public function status() {
        $isLoggedIn = $this->isLoggedIn();

        // QUICK LINKS
        // Config auslesen
        $configFile = __DIR__ . '/../config/apps.json';
        $quicks = [];
        $config = is_file($configFile) ? json_decode((string) file_get_contents($configFile), true) : null;

        if (is_array($config) && isset($config['quicks']) && is_array($config['quicks'])) {
            $userGroups = array_map('strval', $_SESSION['oidc_groups'] ?? []);
            foreach ($config['quicks'] as $quick) {
                if (!is_array($quick) || !isset($quick['name'], $quick['url'], $quick['groups'])) {
                    continue;
                }
                $requiredGroups = array_map('strval', (array) $quick['groups']);
                if (array_intersect($userGroups, $requiredGroups)) {
                    $url = (string) $quick['url'];
                    $scheme = parse_url($url, PHP_URL_SCHEME);
                    if (!in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
                        continue;
                    }
                    $quicks[] = $quick;
                }
            }
        }

        // SERVICES
        // Config auslesen
        $configFile = __DIR__ . '/../config/services.json';
        $config = is_file($configFile) ? json_decode((string) file_get_contents($configFile), true) : null;
        $services = is_array($config) && isset($config['services']) && is_array($config['services']) ? $config['services'] : [];

        $pageTitle = 'Status - CanTab HomeServer';
        $description = 'Status des CanTab HomeServers';
        $css = array('dashboard', 'status');
        $canonical = 'https://cantab-corp.de/status';
        $this->render('pages/status', compact('pageTitle', 'canonical', 'description', 'css', 'quicks', 'services', 'isLoggedIn'));
    }

    public function statusCheck() {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        session_write_close();

        // Config auslesen
        $configFile = __DIR__ . '/../config/services.json';
        $config = is_file($configFile) ? json_decode((string) file_get_contents($configFile), true) : null;
        $services = is_array($config) && isset($config['services']) && is_array($config['services']) ? $config['services'] : [];

        $multi = curl_multi_init();
        $handles = [];
        foreach ($services as $id => $service) {
            $handle = curl_init($service['url']);
            curl_setopt_array($handle, [
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 6,
                CURLOPT_USERAGENT => 'CanTab-Status/1.0',
                CURLOPT_WRITEFUNCTION => static fn($handle, $data) => strlen($data),
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            ]);
            curl_multi_add_handle($multi, $handle);
            $handles[$id] = $handle;
        }
        do {
            $result = curl_multi_exec($multi, $running);
            if ($running && $result === CURLM_OK) {
                curl_multi_select($multi, 1.0);
            }
        } while ($running && $result === CURLM_OK);
        $statuses = [];
        foreach ($handles as $id => $handle) {
            $code = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $reachable = curl_errno($handle) === 0 && $code >= 100 && $code < 500;
            $statuses[$id] = [
                'reachable' => $reachable,
                'latency_ms' => $reachable ? (int) round(curl_getinfo($handle, CURLINFO_TOTAL_TIME) * 1000) : null,
            ];
            curl_multi_remove_handle($multi, $handle);
            curl_close($handle);
        }
        curl_multi_close($multi);
        echo json_encode($statuses);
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

            header('Location: /home', true, 302);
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

    public function dashboard() {
        if (!$this->isLoggedIn()) {
            header('Location: /', true, 302);
            exit;
        }

        // APPLICATIONS AND QUICK LINKS
        // Config auslesen
        $configFile = __DIR__ . '/../config/apps.json';
        $apps = [];
        $quicks = [];
        $config = is_file($configFile) ? json_decode((string) file_get_contents($configFile), true) : null;

        if (is_array($config) && isset($config['apps']) && is_array($config['apps'])&& isset($config['quicks']) && is_array($config['quicks'])) {
            $userGroups = array_map('strval', $_SESSION['oidc_groups'] ?? []);
            foreach ($config['apps'] as $app) {
                if (!is_array($app) || !isset($app['name'], $app['url'], $app['groups'])) {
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
            foreach ($config['quicks'] as $quick) {
                if (!is_array($quick) || !isset($quick['name'], $quick['url'], $quick['groups'])) {
                    continue;
                }
                $requiredGroups = array_map('strval', (array) $quick['groups']);
                if (array_intersect($userGroups, $requiredGroups)) {
                    $url = (string) $quick['url'];
                    $scheme = parse_url($url, PHP_URL_SCHEME);
                    if (!in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
                        continue;
                    }
                    $quicks[] = $quick;
                }
            }
        }

        // WIKI ARTICLES
        // Config auslesen
        $configFile = __DIR__ . '/../config/wiki.json';
        $config = is_file($configFile) ? json_decode((string) file_get_contents($configFile), true) : null;
        $wikiArticles = is_array($config) && isset($config['articles']) && is_array($config['articles']) ? $config['articles'] : [];

        $pageTitle = 'Home - CanTab HomeServer';
        $description = 'Startseite für CanTab Benutzer';
        $css = array('dashboard');
        $canonical = 'https://cantab-corp.de/home';
        $this->render('pages/dashboard', compact('pageTitle', 'canonical', 'description', 'css', 'apps', 'quicks', 'wikiArticles'));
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
