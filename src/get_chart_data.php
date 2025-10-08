<?php
// src/get_chart_data.php

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

try {
    // Gestion du filtre par mois
    $selected_month = $_GET['month'] ?? '';
    $date_filter_sql = '';
    if (!empty($selected_month) && preg_match('/^\d{4}-\d{2}$/', $selected_month)) {
        $date_filter_sql = "AND DATE_FORMAT(r.reservation_time, '%Y-%m') = :selected_month";
    }

    // Couleurs pour le graphique
    $chart_colors = [
        'rgba(197, 164, 126, 1)', 'rgba(90, 90, 90, 1)',
        'rgba(255, 99, 132, 1)',  'rgba(54, 162, 235, 1)',
        'rgba(153, 102, 255, 1)'
    ];

    // Requête pour les données du graphique comparatif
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
    if (!empty($selected_month)) {
        $comparativeStmt->execute([':selected_month' => $selected_month]);
    } else {
        $comparativeStmt->execute();
    }
    $comparative_data = $comparativeStmt->fetchAll(PDO::FETCH_ASSOC);

    // Formatage des données pour Chart.js
    $chart_data = [
        'labels' => array_column($comparative_data, 'name'),
        'datasets' => [[
            'label' => 'Revenu Total',
            'data' => array_column($comparative_data, 'total_revenue'),
            'backgroundColor' => $chart_colors
        ]]
    ];

    echo json_encode($chart_data);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error.']);
}