<?php
// public/admin.php
include 'header.php';
require_once __DIR__ . '/../config/db.php';

// NOTE: Dans une vraie application, cette page devrait être protégée par un mot de passe.

// Initialisation de la structure de données pour le tableau de bord
$dashboard_data = [
    'total_revenue' => 0,
    'completed_reservations' => 0,
    'total_reservations' => 0,
    'global_revenue_trend' => [],
    'all_reservations' => [],
    'barbers_comparative_performance' => [],
    'barbers_pie_chart_data' => [],
    'pending_quests' => [],
];

try {
    // Gestion du filtre par mois
    $selected_month = $_GET['month'] ?? '';
    $date_filter_sql = '';
    if ($selected_month) {
        $date_filter_sql = "AND DATE_FORMAT(r.reservation_time, '%Y-%m') = :selected_month";
    }

    // 1. Calcul des statistiques globales (revenu total et réservations terminées)
    $globalStatsStmt = $pdo->query("
        SELECT 
            SUM(s.price) as total_revenue,
            COUNT(r.id) as completed_reservations
        FROM reservations r
        JOIN services s ON r.service_id = s.id
        WHERE r.status = 'completed'
    ");
    $globalStats = $globalStatsStmt->fetch(PDO::FETCH_ASSOC);
    if ($globalStats) {
        $dashboard_data['total_revenue'] = $globalStats['total_revenue'] ?? 0;
        $dashboard_data['completed_reservations'] = $globalStats['completed_reservations'] ?? 0;
    }

    // Calcul du nombre total de réservations
    $dashboard_data['total_reservations'] = $pdo->query("SELECT COUNT(id) FROM reservations")->fetchColumn();

    // 2. Calcul de la tendance des revenus globaux sur 12 mois
    $globalRevenueTrendStmt = $pdo->query("
        SELECT
            DATE_FORMAT(r.reservation_time, '%Y-%m') AS month,
            SUM(s.price) AS monthly_revenue
        FROM reservations r
        JOIN services s ON r.service_id = s.id
        WHERE r.status = 'completed' AND r.reservation_time >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY month
        ORDER BY month ASC
    ");
    $global_monthly_revenues = $globalRevenueTrendStmt->fetchAll(PDO::FETCH_ASSOC);

    // Préparation des données pour le graphique global (labels et data)
    $global_labels = [];
    $temp_global_data = [];
    for ($i = 11; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $global_labels[] = date('M Y', strtotime($month));
        $temp_global_data[$month] = 0;
    }
    foreach ($global_monthly_revenues as $revenue) {
        $month_key = $revenue['month'];
        if (isset($temp_global_data[$month_key])) {
            $temp_global_data[$month_key] = (float)$revenue['monthly_revenue'];
        }
    }
    $dashboard_data['global_revenue_trend'] = [
        'labels' => $global_labels,
        'data' => array_values($temp_global_data)
    ];

    // 3. Récupérer tous les barbiers et l'historique des réservations
    $all_barbers_with_xp = $pdo->query("SELECT id, name, xp FROM barbers")->fetchAll(PDO::FETCH_ASSOC);
    $dashboard_data['all_reservations'] = $pdo->query("
        -- NOUVEAU : Ajout d'une limite pour éviter de charger des milliers de lignes
        SELECT r.id, r.reservation_time, c.name AS client_name, b.name AS barber_name, b.id AS barber_id, s.name AS service_name, r.status
        FROM reservations r
        JOIN clients c ON r.client_id = c.id
        JOIN barbers b ON r.barber_id = b.id
        JOIN services s ON r.service_id = s.id
        ORDER BY r.reservation_time DESC
        LIMIT 25 -- On affiche les 25 plus récentes pour commencer
    ")->fetchAll(PDO::FETCH_ASSOC);

    // 4. Préparation des données pour les graphiques des barbiers
    $chart_colors = [
        'rgba(197, 164, 126, 1)', 'rgba(90, 90, 90, 1)',
        'rgba(255, 99, 132, 1)',  'rgba(54, 162, 235, 1)',
        'rgba(153, 102, 255, 1)'
    ];

    // a) Données pour le graphique comparatif (nouvelle logique)
    $barber_names = [];
    $barber_revenues = [];
    $sql_comparative = "
        SELECT b.name, SUM(s.price) as total_revenue
        FROM reservations r
        JOIN barbers b ON r.barber_id = b.id
        JOIN services s ON r.service_id = s.id
        WHERE r.status = 'completed'
        {$date_filter_sql}
        GROUP BY b.id, b.name
        ORDER BY total_revenue DESC
    ";
    $comparativeStmt = $pdo->prepare($sql_comparative);
    if ($selected_month) {
        $comparativeStmt->execute([':selected_month' => $selected_month]);
    } else {
        $comparativeStmt->execute();
    }
    $comparative_data = $comparativeStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($comparative_data as $data) {
        $barber_names[] = $data['name'];
        $barber_revenues[] = (float)$data['total_revenue'];
    }
    $dashboard_data['barbers_comparative_performance'] = [
        'labels' => $barber_names,
        'datasets' => [['label' => 'Revenu Total', 'data' => $barber_revenues, 'backgroundColor' => $chart_colors]]
    ];

    // b) Répartition des services pour les graphiques circulaires (OPTIMISÉ : 1 seule requête au lieu de N+1)
    $pieChartDataStmt = $pdo->query("
        SELECT 
            b.id as barber_id, 
            b.name as barber_name, 
            s.name as service_name, 
            COUNT(r.id) as service_count
        FROM reservations r
        JOIN services s ON r.service_id = s.id
        JOIN barbers b ON r.barber_id = b.id
        WHERE r.status = 'completed'
        GROUP BY b.id, b.name, s.name
        ORDER BY b.name, service_count DESC
    ");
    $all_services_distribution = $pieChartDataStmt->fetchAll(PDO::FETCH_ASSOC);

    // On regroupe les résultats par barbier en PHP
    $pie_data_by_barber = [];
    foreach ($all_services_distribution as $row) {
        $pie_data_by_barber[$row['barber_id']]['id'] = $row['barber_id'];
        $pie_data_by_barber[$row['barber_id']]['name'] = $row['barber_name'];
        $pie_data_by_barber[$row['barber_id']]['services_distribution']['labels'][] = $row['service_name'];
        $pie_data_by_barber[$row['barber_id']]['services_distribution']['data'][] = $row['service_count'];
    }
    // On s'assure que même les barbiers sans réservation apparaissent
    foreach ($all_barbers_with_xp as $barber) {
        if (!isset($pie_data_by_barber[$barber['id']])) {
            $pie_data_by_barber[$barber['id']] = ['id' => $barber['id'], 'name' => $barber['name'], 'services_distribution' => ['labels' => [], 'data' => []]];
        }
    }
    $dashboard_data['barbers_pie_chart_data'] = array_values($pie_data_by_barber);

    // 5. Récupérer les quêtes en attente de validation
    $dashboard_data['pending_quests'] = $pdo->query("
        SELECT q.id, b.name as barber_name, s.name as service_name, q.submission_date
        FROM barber_quests q
        JOIN barbers b ON q.barber_id = b.id
        JOIN services s ON q.service_id = s.id
        WHERE q.status = 'pending'
        ORDER BY q.submission_date ASC
    ")->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {
    // En production, logguer l'erreur plutôt que de l'afficher
    die("Erreur de base de données : " . $e->getMessage());
}
?>

<div id="main-content" class="visible">
    <main>
        <h2>Dashboard Administrateur</h2>

        <div class="admin-dashboard">
            <!-- Cartes de résumé global -->
            <section class="summary-cards">
                <div class="summary-card">
                    <h4>Revenu Total (Terminé)</h4>
                    <p class="stat"><?php echo number_format($dashboard_data['total_revenue'], 0, ',', ' '); ?> FCFA</p>
                </div>
                <div class="summary-card">
                    <h4>Rendez-vous terminés</h4>
                    <p class="stat"><?php echo $dashboard_data['completed_reservations']; ?></p>
                </div>
                <div class="summary-card">
                    <h4>Rendez-vous Total</h4>
                    <p class="stat"><?php echo $dashboard_data['total_reservations']; ?></p>
                </div>
            </section>

            <!-- Graphique global des revenus -->
            <section class="global-performance-card">
                <h3>Tendance des Revenus Globaux (12 derniers mois)</h3>
                <canvas id="chart-global-revenue"></canvas>
            </section>

            <!-- Classement par XP -->
            <section class="xp-ranking-card">
                <h3>Classement par Expérience (XP)</h3>
                <table class="history-table">
                    <thead>
                        <tr><th>Rang</th><th>Barbier</th><th>XP</th></tr>
                    </thead>
                    <tbody>
                        <?php
                            $ranked_barbers = $all_barbers_with_xp;
                            usort($ranked_barbers, fn($a, $b) => $b['xp'] <=> $a['xp']);
                        ?>
                        <?php foreach ($ranked_barbers as $index => $barber): ?>
                            <tr>
                                <td>#<?php echo $index + 1; ?></td>
                                <td data-barber-name-id="<?php echo $barber['id']; ?>"><?php echo htmlspecialchars($barber['name']); ?></td>
                                <td data-barber-xp-id="<?php echo $barber['id']; ?>"><?php echo htmlspecialchars($barber['xp']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <!-- Section de Jeu - Validation des Tâches -->
            <section class="quest-validation-card">
                <h3>Validation des Tâches des Barbiers</h3>
                <?php if (empty($dashboard_data['pending_quests'])): ?>
                    <p>Aucune tâche en attente de validation.</p>
                <?php else: ?>
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Date Soumission</th>
                                <th>Barbier</th>
                                <th>Tâche (Prestation)</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dashboard_data['pending_quests'] as $quest): ?>
                                <tr id="quest-row-<?php echo $quest['id']; ?>">
                                    <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($quest['submission_date']))); ?></td>
                                    <td><?php echo htmlspecialchars($quest['barber_name']); ?></td>
                                    <td><?php echo htmlspecialchars($quest['service_name']); ?></td>
                                    <td><button class="validate-quest-btn" data-quest-id="<?php echo $quest['id']; ?>">Valider (+1 XP)</button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <!-- Gestion des Réservations -->
            <section class="reservations-management-card">
                <h3>Gestion des Réservations</h3>
                <p>Affichage des 25 dernières réservations. Une pagination complète peut être ajoutée si nécessaire.</p>
                <table class="history-table">
                    <thead>
                        <tr><th>Date & Heure</th><th>Client</th><th>Barbier</th><th>Prestation</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dashboard_data['all_reservations'] as $res): ?>
                            <tr>
                                <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($res['reservation_time']))); ?></td>
                                <td><?php echo htmlspecialchars($res['client_name']); ?></td>
                                <td><?php echo htmlspecialchars($res['barber_name']); ?></td>
                                <td><?php echo htmlspecialchars($res['service_name']); ?></td>
                                <td>
                                    <select class="status-select" data-reservation-id="<?php echo $res['id']; ?>">
                                        <option value="confirmed" <?php echo $res['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmée</option>
                                        <option value="completed" <?php echo $res['status'] === 'completed' ? 'selected' : ''; ?>>Terminée</option>
                                        <option value="cancelled" <?php echo $res['status'] === 'cancelled' ? 'selected' : ''; ?>>Annulée</option>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <!-- Graphique comparatif des barbiers -->
            <section class="comparative-performance-card">
                <h3>Performances Comparées par Barbier</h3>
                <form method="GET" action="admin.php" class="chart-filter-form">
                    <label for="month-filter">Afficher les performances pour :</label>
                    <input type="month" id="month-filter" name="month" value="<?php echo htmlspecialchars($selected_month); ?>">
                    <button type="submit">Filtrer</button>
                    <?php if ($selected_month): ?>
                        <a href="admin.php" class="clear-filter-button">Voir le total</a>
                    <?php endif; ?>
                </form>
                <p class="chart-title-helper"><?php echo $selected_month ? 'Mois de ' . date('F Y', strtotime($selected_month)) : 'Toutes périodes confondues'; ?></p>
                <canvas id="chart-barbers-comparative"></canvas>
            </section>

            <!-- Analyse détaillée par barbier (Graphiques Camembert) -->
            <section class="detailed-analysis-grid"></section>
        </div>
    </main>
</div>

<!-- 
    Ce script injecte les données PHP dans une variable JavaScript globale.
    C'est une méthode propre pour passer des données du backend au frontend
    tout en gardant le code JavaScript principal dans un fichier séparé.
-->
<script>
    window.adminDashboardOptions = {
        php: {
            globalTrend: <?php echo json_encode($dashboard_data['global_revenue_trend'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
            comparative: <?php echo json_encode($dashboard_data['barbers_comparative_performance'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
            pieData: <?php echo json_encode($dashboard_data['barbers_pie_chart_data'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>
        }
    };
</script>

<?php
include 'footer.php';
?>
