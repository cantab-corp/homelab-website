<?php
$displayName = htmlspecialchars((string) ($_SESSION['oidc_display_name'] ?? 'Nutzer'), ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars((string) ($_SESSION['oidc_email'] ?? ''), ENT_QUOTES, 'UTF-8');
$greeting = "Hallo, " . $displayName;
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
                    <form method="post" action="/oidc/logout">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <button class="button logout-button" type="submit">Abmelden</button>
                    </form>
                </div>
                
                <a class="status-button" href="/status">
                    <p>Zum Status-Check</p>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right preview-icon"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            </div></div>

            <div class="wrapper spawn mobile"><section id="dashboard-quick" class="dashboard-section quick" aria-labelledby="quick-heading">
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
                            <div class="wrapper spawn mobile"><a class="card" href="<?= $url ?>" target="_blank" rel="noopener noreferrer">
                                <div class="icon"><?= $icons[$quick['icon'] ?? ''] ?? '' ?></div>
                                <span class="copy">
                                    <strong><?= $name ?></strong>
                                </span>
                            </a></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section></div>

        </div>
        <!-- END LEFT COLUMN -->

        <!-- RIGHT COLUMN -->
        <div class="dashboard-column dashboard-column-right">

            <div class="wrapper spawn"><p id="greetingWide" class="dashboard-greeting-wide cal-sans"><?= $greeting ?></p></div>

            <div class="wrapper spawn"><section id="dashboard-wiki" class="dashboard-section wiki" aria-labelledby="wiki-heading">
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
            </section></div>

            <div class="wrapper spawn"><section id="dashboard-apps" class="dashboard-section" aria-labelledby="apps-heading">
                <h2 id="apps-heading" class="head">Direkt zu den Programmen</h2>
                <?php if (empty($apps)): ?>
                    <p class="no-apps">Für dein Benutzerkonto sind aktuell keine Programme verfügbar.</p>
                <?php else: ?>
                    <div class="grid">
                        <?php foreach ($apps as $app): ?>
                            <?php
                            $name = htmlspecialchars((string) $app['name'], ENT_QUOTES, 'UTF-8');
                            $description = htmlspecialchars((string) $app['description'], ENT_QUOTES, 'UTF-8');
                            $url = htmlspecialchars((string) $app['url'], ENT_QUOTES, 'UTF-8');
                            ?>
                            <div class="wrapper spawn"><a class="card blur bshadow" href="<?= $url ?>" target="_blank" rel="noopener noreferrer">
                                <img class="icon" aria-hidden="true" src="<?= htmlspecialchars((string) ($app['icon'] ?? '/favicon.svg'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= $name ?>">
                                <span class="copy">
                                    <strong><?= $name ?></strong>
                                    <span><?= $description ?></span>
                                </span>
                            </a></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section></div>

        </div>
        <!-- END RIGHT COLUMN -->

    </div>
</section>

<script>
    document.documentElement.classList.add('js');

    document.querySelectorAll('.spawn').forEach((column, index) => {
        column.style.animationDelay = `${index * 50}ms`;
        column.classList.add('animate');
    });
</script>

<?php require_once __DIR__ . '/dashboard/greeting.php'; ?>