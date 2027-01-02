<?php
$greetingConfigPath = __DIR__ . '/../../../config/greeting.json';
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