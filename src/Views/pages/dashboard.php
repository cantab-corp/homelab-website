<?php
$displayName = htmlspecialchars((string) ($_SESSION['oidc_display_name'] ?? 'Nutzer'), ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars((string) ($_SESSION['oidc_email'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<section id="dashboard">
    <div class="dashboard-header bshadow">
        <div>
            <h1 class="eyebrow poppins">CanTab Dashboard</h1>
            <p id="greeting" class="cal-sans">Hallo, <?= $displayName ?></p>
            <?php if ($email !== ''): ?>
                <p class="account-email"><?= $email ?></p>
            <?php endif; ?>
        </div>
        <form method="post" action="/oidc/logout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <button class="button logout-button" type="submit">Abmelden</button>
        </form>
    </div>


    <section id="dashboard-apps" aria-labelledby="apps-heading">
        <h2 id="apps-heading" class="head">Deine Apps</h2>
        <?php if (empty($quicks)): ?>
            <p class="no-apps">Für dein Benutzerkonto sind aktuell keine Apps verfügbar.</p>
        <?php else: ?>
            <div class="dashboard-quick-grid">
                <?php foreach ($quicks as $quick): ?>
                    <?php
                    $name = htmlspecialchars((string) $quick['name'], ENT_QUOTES, 'UTF-8');
                    $url = htmlspecialchars((string) $quick['url'], ENT_QUOTES, 'UTF-8');
                    ?>
                    <a class="dashboard-quick-card" href="<?= $url ?>" target="_blank" rel="noopener noreferrer">
                        <img class="quick-icon bshadow" aria-hidden="true" src="<?= htmlspecialchars((string) ($quick['icon'] ?? '/favicon.svg'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= $name ?>">
                        <span class="app-copy">
                            <strong><?= $name ?></strong>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section id="dashboard-apps" aria-labelledby="apps-heading" style="margin-top: -1rem;">
        <h2 id="apps-heading" class="head">Direkt zu den Programmen</h2>
        <?php if (empty($apps)): ?>
            <p class="no-apps">Für dein Benutzerkonto sind aktuell keine Apps verfügbar.</p>
        <?php else: ?>
            <div class="dashboard-app-grid">
                <?php foreach ($apps as $app): ?>
                    <?php
                    $name = htmlspecialchars((string) $app['name'], ENT_QUOTES, 'UTF-8');
                    $description = htmlspecialchars((string) $app['description'], ENT_QUOTES, 'UTF-8');
                    $url = htmlspecialchars((string) $app['url'], ENT_QUOTES, 'UTF-8');
                    ?>
                    <a class="dashboard-app-card blur bshadow" href="<?= $url ?>" target="_blank" rel="noopener noreferrer">
                        <img class="app-icon" aria-hidden="true" src="<?= htmlspecialchars((string) ($app['icon'] ?? '/favicon.svg'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= $name ?>">
                        <span class="app-copy">
                            <strong><?= $name ?></strong>
                            <span><?= $description ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</section>
