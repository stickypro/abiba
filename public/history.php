<?php
// public/history.php

include 'header.php';
require_once __DIR__ . '/../config/db.php';

$reservations = [];
try {
    // Requête pour récupérer l'historique complet des réservations
    $stmt = $pdo->query("
        SELECT 
            r.id,
            r.reservation_time,
            c.name AS client_name,
            b.name AS barber_name,
            s.name AS service_name,
            r.status
        FROM 
            reservations r
        JOIN 
            clients c ON r.client_id = c.id
        JOIN 
            barbers b ON r.barber_id = b.id
        JOIN 
            services s ON r.service_id = s.id
        ORDER BY 
            r.reservation_time DESC
    ");
    $reservations = $stmt->fetchAll();
} catch (PDOException $e) {
    echo "<p>Erreur lors de la récupération de l'historique : " . $e->getMessage() . "</p>";
}
?>

<main>
    <h2>Historique des Réservations</h2>

    <table class="history-table">
        <thead>
            <tr>
                <th>Date & Heure</th>
                <th>Client</th>
                <th>Barbier</th>
                <th>Prestation</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reservations as $res): ?>
                <tr>
                    <td data-label="Date & Heure"><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($res['reservation_time']))); ?></td>
                    <td data-label="Client"><?php echo htmlspecialchars($res['client_name']); ?></td>
                    <td data-label="Barbier"><?php echo htmlspecialchars($res['barber_name']); ?></td>
                    <td data-label="Prestation"><?php echo htmlspecialchars($res['service_name']); ?></td>
                    <td data-label="Statut"><?php echo htmlspecialchars(ucfirst($res['status'])); ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($reservations)): ?>
                <tr>
                    <td colspan="5" style="text-align: center;">Aucune réservation pour le moment.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</main>

<?php
include 'footer.php';
?>