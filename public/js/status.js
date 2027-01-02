const cards = document.querySelectorAll('.status .card');

fetch('/status/check', { cache: 'no-store' })
    .then((response) => {
        if (!response.ok) throw new Error('Statusabfrage fehlgeschlagen');
        return response.json();
    })
    .then((statuses) => {
        cards.forEach((card) => {
            const result = statuses[card.dataset.service];
            const reachable = result?.reachable;
            if (typeof reachable !== 'boolean') {
                card.querySelector('.status-label').textContent = 'Prüfung fehlgeschlagen';
                return;
            }
            card.classList.add(reachable ? 'is-reachable' : 'is-unreachable');
            card.querySelector('.status-label').textContent = reachable
                ? `Erreichbar · ${result.latency_ms} ms`
                : 'Nicht erreichbar';
        });
    })
    .catch(() => {
        cards.forEach((card) => {
            card.querySelector('.status-label').textContent = 'Prüfung fehlgeschlagen';
        });
    });
