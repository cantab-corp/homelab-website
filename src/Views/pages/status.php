<section id="dashboard">
    <div class="dashboard-header status-panel">
        <div>
            <p class="eyebrow">CanTab HomeServer</p>
            <h1>Status</h1>
            <p>Hier siehst du alle Web-Services und ob sie erreichbar sind.</p>
        </div>
        <div class="status-grid" aria-label="Status der Web-Services">
            <?php foreach ($services as $id => $service): ?>
                <div class="status-card" data-service="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="status-service-heading">
                        <?php if (!empty($service['logo']) && (in_array(strtolower((string) parse_url($service['logo'], PHP_URL_SCHEME)), ['http', 'https'], true) || (str_starts_with($service['logo'], '/') && !str_starts_with($service['logo'], '//')))): ?>
                            <img class="status-logo" src="<?= htmlspecialchars($service['logo'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                        <?php endif; ?>
                        <div class="status-service">
                            <strong><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= htmlspecialchars(parse_url($service['url'], PHP_URL_HOST), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                    <span class="status-indicator" role="status"><span class="status-dot" aria-hidden="true"></span><span class="status-label">Wird geprüft</span></span>
                </div>
            <?php endforeach; ?>
        </div>
        <noscript><p>Bitte aktiviere JavaScript, um den Status zu prüfen.</p></noscript>
    </div>
</section>
<script src="/js/status.js" defer></script>
