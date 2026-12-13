<?php

class Controller {
    private function render($view, $vars = []) {
        extract($vars);

        ob_start();
        require __DIR__ . "/../Views/$view.php";
        $content = ob_get_clean();

        require __DIR__ . "/../Views/layout/main.php";
    }

    public function sitemap() {
        require __DIR__ . "/../Views/other/sitemap.xml";
    }

    public function index() {
        $pageTitle = 'CanTab HomeServer';
        $description = 'HomeServer Projekt von Finn und Paul';
        $css = array('index', 'hero');
        $canonical = 'https://cantab-corp.de/';
        $this->render('pages/index', compact('pageTitle', 'canonical', 'description', 'css'));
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
