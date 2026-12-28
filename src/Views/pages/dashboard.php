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
            <p id="greetingWide" class="dashboard-greeting-wide cal-sans"><?= $greeting ?></p>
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
                    <p class="no-apps">Für dein Benutzerkonto sind aktuell keine Programme verfügbar.</p>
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


<?php
$greetingConfigPath = __DIR__ . '/../../config/greeting.json';
$greetingConfig = json_decode(
    file_get_contents($greetingConfigPath),
    true
);
if (!is_array($greetingConfig)) {
    throw new RuntimeException('Invalid greeting configuration.');
}
?>

<script>
    window.GREETING_USER = "<?= $displayName ?>";

    window.GREETING_CONFIG = <?= json_encode(
        $greetingConfig,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;
</script>
<script>

(() => {
    const config = window.GREETING_CONFIG;
    const userName = window.GREETING_USER || "User";

    if (!config) {
        console.error("Greeting configuration not found.");
        return;
    }

    /**
     * Prüft, ob eine Kategorie aktuell verwendet werden darf.
     */
    function isCategoryAvailable(category, now) {
        if (!category.condition) {
            return true;
        }

        const condition = category.condition;

        // Zeitabhängige Bedingung
        if (condition.start !== undefined && condition.end !== undefined) {
            const hour = now.getHours();

            const isInTimeRange = condition.start > condition.end
                ? hour >= condition.start || hour < condition.end
                : hour >= condition.start && hour < condition.end;

            if (!isInTimeRange) {
                return false;
            }
        }

        // Datumsabhängige Bedingung (MM-DD)
        if (condition.dates) {
            const currentDate = [
                String(now.getMonth() + 1).padStart(2, "0"),
                String(now.getDate()).padStart(2, "0")
            ].join("-");

            if (!condition.dates.includes(currentDate)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Wählt eine Kategorie anhand ihrer Gewichtung aus.
     */
    function selectWeightedCategory(categories) {
        const totalWeight = categories.reduce(
            (sum, category) => sum + category.weight,
            0
        );

        let random = Math.random() * totalWeight;

        for (const category of categories) {
            random -= category.weight;

            if (random < 0) {
                return category;
            }
        }

        return categories[0];
    }

    /**
     * Ermittelt eine zufällige Begrüßung.
     */
    function getGreeting() {
        const now = new Date();

        const availableCategories = Object.values(config)
            .filter(category =>
                Array.isArray(category.messages) &&
                category.messages.length > 0 &&
                Number.isFinite(category.weight) &&
                category.weight > 0 &&
                isCategoryAvailable(category, now)
            );

        if (availableCategories.length === 0) {
            return "Hallo, " + userName + "!";
        }

        const selectedCategory = selectWeightedCategory(
            availableCategories
        );

        const messages = selectedCategory.messages;

        const message = messages[
            Math.floor(Math.random() * messages.length)
        ];

        return message.replace(/\{name\}/g, userName);
    }
    
    var greeting = getGreeting();
    document.getElementById("greeting").textContent = greeting;
    document.getElementById("greetingWide").textContent = greeting;
    
})();

</script>