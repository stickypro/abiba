// public/admin.js

document.addEventListener('DOMContentLoaded', function() {
    // On récupère les données PHP injectées dans la page via un script dédié
    const options = window.adminDashboardOptions || { php: {} };

    // --- GRAPHIQUE GLOBAL ---
    if (document.getElementById('chart-global-revenue') && options.php.globalTrend) {
        new Chart(document.getElementById('chart-global-revenue'), {
            type: 'line',
            data: {
                labels: options.php.globalTrend.labels,
                datasets: [{
                    label: 'Revenu Global Mensuel (FCFA)',
                    data: options.php.globalTrend.data,
                    fill: true,
                    backgroundColor: 'rgba(197, 164, 126, 0.2)',
                    borderColor: 'rgba(197, 164, 126, 1)',
                    tension: 0.3
                }]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { callback: value => value + ' FCFA' } } } }
        });
    }

    // --- GRAPHIQUE COMPARATIF ---
    if (document.getElementById('chart-barbers-comparative') && options.php.comparative) {
        new Chart(document.getElementById('chart-barbers-comparative'), {
            type: 'bar',
            data: options.php.comparative,
            options: {
                responsive: true,
                interaction: { mode: 'index', intersect: false },
                barPercentage: 0.8,
                categoryPercentage: 0.9,
                scales: { y: { beginAtZero: true, ticks: { callback: value => value + ' FCFA' } } },
                plugins: { legend: { position: 'top' } }
            }
        });
    }

    // --- GRAPHIQUES CIRCULAIRES ---
    (function setupPieCharts() {
        const container = document.querySelector('.detailed-analysis-grid');
        if (!container || !options.php.pieData) return;
        container.innerHTML = '<h3>Répartition des Prestations par Barbier</h3>';
        const pieColors = ['rgba(197, 164, 126, 0.8)', 'rgba(90, 90, 90, 0.8)', 'rgba(148, 129, 108, 0.8)', 'rgba(213, 193, 171, 0.8)', 'rgba(50, 50, 50, 0.8)'];

        options.php.pieData.forEach(barber => {
            const card = document.createElement('div');
            card.className = 'barber-performance-card';
            const title = document.createElement('h4');
            title.textContent = barber.name;
            const canvas = document.createElement('canvas');
            card.append(title, canvas);
            container.append(card);

            if (barber.services_distribution && barber.services_distribution.data.length > 0) {
                new Chart(canvas, {
                    type: 'pie',
                    data: {
                        labels: barber.services_distribution.labels,
                        datasets: [{ data: barber.services_distribution.data, backgroundColor: pieColors, borderWidth: 2 }]
                    },
                    options: { responsive: true, plugins: { legend: { position: 'top' } } }
                });
            }
        });
    })();

    // --- GESTION DES STATUTS DE RÉSERVATION ---
    document.querySelectorAll('.status-select').forEach(select => {
        select.addEventListener('change', function() {
            this.disabled = true;
            fetch('../src/update_reservation_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ reservation_id: this.dataset.reservationId, new_status: this.value })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.updated_xp_data) {
                    const xpCell = document.querySelector(`td[data-barber-xp-id="${data.updated_xp_data.barber_id}"]`);
                    if (xpCell) {
                        xpCell.textContent = data.updated_xp_data.new_xp;
                        xpCell.style.backgroundColor = '#c5a47e';
                        setTimeout(() => { xpCell.style.backgroundColor = ''; }, 1500);
                    }
                } else if (!data.success) {
                    alert('Erreur: ' + data.message);
                }
            })
            .finally(() => { this.disabled = false; });
        });
    });

    // --- GESTION DE LA VALIDATION DES QUÊTES ---
    document.querySelectorAll('.validate-quest-btn').forEach(button => {
        button.addEventListener('click', function() {
            const questId = this.dataset.questId;
            this.disabled = true;
            this.textContent = 'Validation...';

            fetch('../src/validate_quest.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ quest_id: questId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Supprimer la ligne du tableau
                    document.getElementById(`quest-row-${questId}`).remove();
                    // Mettre à jour l'XP dans le tableau de classement
                    const xpCell = document.querySelector(`td[data-barber-xp-id="${data.barber_id}"]`);
                    if (xpCell) {
                        xpCell.textContent = data.new_xp;
                    }
                } else {
                    alert('Erreur: ' + data.message);
                    this.disabled = false;
                    this.textContent = 'Valider (+1 XP)';
                }
            });
        });
    });
});