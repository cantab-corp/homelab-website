<?php
$email = $isLoggedIn? htmlspecialchars((string) ($_SESSION['oidc_email'] ?? ''), ENT_QUOTES, 'UTF-8'): 'Melde dich an um auf dein Dashboard zuzugreifen.';
$greeting = 'Status-Check';
require_once __DIR__ . '/../../config/icons.php';
?>

<section id="dashboard">
    <div class="dashboard-columns">

        <!-- LEFT COLUMN -->
        <div class="dashboard-column dashboard-column-left">

            <div class="wrapper spawn mobile"><div class="dashboard-header bshadow">
                <div class="content">
                    <h1 class="eyebrow poppins">CanTab Dashboard</h1>
                    <p id="greeting" class="cal-sans"><?= $greeting ?></p>
                    <?php if ($email !== ''): ?>
                        <p class="account-email"><?= $email ?></p>
                    <?php endif; ?>
                    <?php if ($isLoggedIn): ?>
                        <form method="post" action="/oidc/logout">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                            <button class="button logout-button" type="submit">Abmelden</button>
                        </form>
                    <?php else: ?>
                        <form><a class="button logout-button" href="/oidc/login">Anmelden</a></form>
                    <?php endif; ?>
                </div>
                <a class="status-button" href="/">
                    <p>Zur Startseite</p>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right preview-icon"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            </div></div>

            <section id="dashboard-quick" class="dashboard-section quick" aria-labelledby="quick-heading">
                <h2 id="quick-heading" class="head">Deine Apps</h2>
                
                <?php if (!$isLoggedIn): ?>
                    <p class="no-apps">Melde dich an, um deine Apps zu sehen.</p>
                <?php else: ?>
                    <?php if (empty($quicks)): ?>
                    <p class="no-apps">Für dein Benutzerkonto sind aktuell keine Apps verfügbar.</p>
                    <?php else: ?>
                    <div class="grid">
                        <?php foreach ($quicks as $quick): ?>
                            <?php
                            $name = htmlspecialchars((string) $quick['name'], ENT_QUOTES, 'UTF-8');
                            $url = htmlspecialchars((string) $quick['url'], ENT_QUOTES, 'UTF-8');
                            
                            ?>
                            <a class="card" href="<?= $url ?>" target="_blank" rel="noopener noreferrer">
                                <div class="icon"><?= $icons[$quick['icon'] ?? ''] ?? '' ?></div>
                                <span class="copy">
                                    <strong><?= $name ?></strong>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>

        </div>
        <!-- END LEFT COLUMN -->

        <!-- RIGHT COLUMN -->
        <div class="dashboard-column dashboard-column-right">
            
            <div class="wrapper spawn"><section id="dashboard-status" class="dashboard-section status" aria-labelledby="status-heading">
                <h1 id="status-heading" class="head">Status-Check</h1>
                <p class="description">Hier siehst du alle Web-Services und ob sie erreichbar sind.</p>
                <?php if (empty($services)): ?>
                    <p class="no-apps">Aktuell keine Services verfügbar.</p>
                <?php else: ?>
                    <div class="grid">
                        <?php foreach ($services as $id => $service): ?>
                            <?php
                            $name = htmlspecialchars((string) $service['name'], ENT_QUOTES, 'UTF-8');
                            $url = htmlspecialchars(parse_url($service['url'], PHP_URL_HOST), ENT_QUOTES, 'UTF-8');
                            $href = htmlspecialchars((string) $service['url'], ENT_QUOTES, 'UTF-8');
                            ?>
                            <div class="wrapper spawn"><a class="card blur bshadow" href="<?= $href ?>" target="_blank" rel="noopener noreferrer"  data-service="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">
                                <div class="heading">
                                    <?php if (!empty($service['logo']) && (in_array(strtolower((string) parse_url($service['logo'], PHP_URL_SCHEME)), ['http', 'https'], true) || (str_starts_with($service['logo'], '/') && !str_starts_with($service['logo'], '//')))): ?>
                                        <img class="icon" src="<?= htmlspecialchars($service['logo'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                                    <?php endif; ?>
                                    <span class="copy">
                                        <strong><?= $name ?></strong>
                                        <span><?= $url ?></span>
                                    </span>
                                </div>
                                <span class="status-indicator" role="status"><span class="status-dot" aria-hidden="true"></span><span class="status-label">Wird geprüft</span></span>
                            </a></div>
                        <?php endforeach; ?>
                    </div>
                    <noscript><p>Bitte aktiviere JavaScript, um den Status zu prüfen.</p></noscript>
                <?php endif; ?>
            </section></div>

        </div>
    </div>
</section>

<script>
    document.documentElement.classList.add('js');

    document.querySelectorAll('.spawn').forEach((column, index) => {
        column.style.animationDelay = `${index * 50}ms`;
        column.classList.add('animate');
    });
</script>

<script src="/js/status.js" defer></script>
