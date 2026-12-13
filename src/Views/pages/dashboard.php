<?php
$displayName = htmlspecialchars((string) ($_SESSION['oidc_display_name'] ?? 'Nutzer'), ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars((string) ($_SESSION['oidc_email'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<section id="dashboard">
    <div class="dashboard-header">
        <div>
            <p class="eyebrow">CanTab Dashboard</p>
            <h1>Hallo, <?= $displayName ?></h1>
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
        <h2 id="apps-heading" class="head">Verfügbare Apps</h2>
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
                        <span class="app-icon" aria-hidden="true">
                            <?= htmlspecialchars((string) ($app['icon'] ?? 'app'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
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
