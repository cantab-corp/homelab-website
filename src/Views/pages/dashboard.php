<?php
$displayName = htmlspecialchars((string) ($_SESSION['oidc_display_name'] ?? 'Nutzer'), ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars((string) ($_SESSION['oidc_email'] ?? ''), ENT_QUOTES, 'UTF-8');
$greeting = "Hallo, " . $displayName;
require_once __DIR__ . '/../../config/icons.php';
?>
<section id="dashboard">
    
    <div class="dashboard-columns">
        <div class="dashboard-column dashboard-column-left">

            <div class="dashboard-header bshadow">
                <div>
                    <h1 class="eyebrow poppins">CanTab Dashboard</h1>
                    <p id="greeting" class="cal-sans"><?= $greeting ?></p>
                    <?php if ($email !== ''): ?>
                        <p class="account-email"><?= $email ?></p>
                    <?php endif; ?>
                </div>
                <form method="post" action="/oidc/logout">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <button class="button logout-button" type="submit">Abmelden</button>
                </form>
            </div>

            <section id="dashboard-quick" class="dashboard-section quick" aria-labelledby="quick-heading">
                <h2 id="quick-heading" class="head">Deine Apps</h2>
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
            </section>            
        </div>

        <div class="dashboard-column dashboard-column-right">
            <p class="dashboard-greeting-wide cal-sans"><?= $greeting ?></p>
            <section id="dashboard-wiki" class="dashboard-section wiki" aria-labelledby="wiki-heading">
                <h2 id="wiki-heading" class="head">Wiki-Einträge</h2>
                <?php if (empty($wikiArticles)): ?>
                    <p class="no-apps">Aktuell sind keine Artikel verfügbar.</p>
                <?php else: ?>
                    <div class="grid">
                        <?php foreach ($wikiArticles as $article): ?>
                            <?php
                            $name = htmlspecialchars((string) $article['title'], ENT_QUOTES, 'UTF-8');
                            $description = htmlspecialchars((string) $article['content'], ENT_QUOTES, 'UTF-8');
                            $url = htmlspecialchars((string) $article['url'], ENT_QUOTES, 'UTF-8');
                            ?>
                            <a class="card blur bshadow" href="<?= $url ?>" target="_blank" rel="noopener noreferrer">
                                <span class="copy">
                                    <strong><?= $name ?></strong>
                                    <span><?= $description ?></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section id="dashboard-apps" class="dashboard-section" aria-labelledby="apps-heading">
                <h2 id="apps-heading" class="head">Direkt zu den Programmen</h2>
                <?php if (empty($apps)): ?>
                    <p class="no-apps">Für dein Benutzerkonto sind aktuell keine Apps verfügbar.</p>
                <?php else: ?>
                    <div class="grid">
                        <?php foreach ($apps as $app): ?>
                            <?php
                            $name = htmlspecialchars((string) $app['name'], ENT_QUOTES, 'UTF-8');
                            $description = htmlspecialchars((string) $app['description'], ENT_QUOTES, 'UTF-8');
                            $url = htmlspecialchars((string) $app['url'], ENT_QUOTES, 'UTF-8');
                            ?>
                            <a class="card blur bshadow" href="<?= $url ?>" target="_blank" rel="noopener noreferrer">
                                <img class="icon" aria-hidden="true" src="<?= htmlspecialchars((string) ($app['icon'] ?? '/favicon.svg'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= $name ?>">
                                <span class="copy">
                                    <strong><?= $name ?></strong>
                                    <span><?= $description ?></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</section>
