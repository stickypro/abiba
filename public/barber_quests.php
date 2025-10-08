<?php
// public/barber_quests.php
include 'header.php';
require_once __DIR__ . '/../config/db.php';
// On récupère toutes les infos des barbiers pour les afficher dans les cartes
$barbers = $pdo->query("SELECT id, name, photo_url, xp FROM barbers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$selected_barber_id = filter_input(INPUT_GET, 'barber_id', FILTER_VALIDATE_INT);

$barber_details = null;
$available_quests = [];
$upcoming_appointments = [];

if ($selected_barber_id) {
    // Récupérer les détails du barbier
    $stmt = $pdo->prepare("SELECT id, name, xp FROM barbers WHERE id = ?");
    $stmt->execute([$selected_barber_id]);
    $barber_details = $stmt->fetch(PDO::FETCH_ASSOC);

    // Récupérer les quêtes disponibles (services que le barbier peut faire)
    // et qui n'ont pas déjà une soumission en attente
    $stmt = $pdo->prepare("
        SELECT s.id, s.name
        FROM services s 
        JOIN barber_services bs ON s.id = bs.service_id
        -- On cherche une tâche qui a été soumise par ce barbier AUJOURD'HUI
        LEFT JOIN barber_quests q ON s.id = q.service_id AND q.barber_id = :barber_id_join AND DATE(q.submission_date) = CURDATE()
        WHERE bs.barber_id = :barber_id_where AND q.id IS NULL
        ORDER BY s.name
    ");
    $stmt->execute([
        ':barber_id_join' => $selected_barber_id,
        ':barber_id_where' => $selected_barber_id
    ]);
    $available_quests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // NOUVEAU: Récupérer les rendez-vous du jour et à venir pour le barbier
    $stmt_rdv = $pdo->prepare("
        SELECT 
            r.reservation_time,
            c.name AS client_name,
            s.name AS service_name,
            r.status
        FROM reservations r
        JOIN clients c ON r.client_id = c.id
        JOIN services s ON r.service_id = s.id
        WHERE r.barber_id = :barber_id AND r.reservation_time >= CURDATE()
        ORDER BY r.reservation_time ASC
    ");
    $stmt_rdv->execute([':barber_id' => $selected_barber_id]);
    $upcoming_appointments = $stmt_rdv->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main>
    <div class="quest-page-container">
        <h2>Espace Barbier - Tâches Quotidiennes</h2>

        <!-- Étape 1: Sélection du Barbier -->
        <?php if (!$barber_details): ?>
            <section id="barber-selection-quests" class="fade-in-section is-visible">
                <h3>Qui êtes-vous ?</h3>
                <div class="barber-list">
                    <?php foreach ($barbers as $barber): ?>
                        <div class="barber-card">
                            <img class="barber-photo" src="/public/assets/images/<?php echo htmlspecialchars($barber['photo_url']); ?>" alt="<?php echo htmlspecialchars($barber['name']); ?>">
                            <div class="barber-overlay">
                                <h3><?php echo htmlspecialchars($barber['name']); ?></h3>
                                <p>XP: <?php echo htmlspecialchars($barber['xp']); ?></p>
                                <a href="barber_quests.php?barber_id=<?php echo $barber['id']; ?>" class="choose-button">Choisir</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Étape 2: Affichage des quêtes si un barbier est sélectionné -->
        <?php if ($barber_details): ?>
            <a href="barber_quests.php" class="change-profile-link">Changer de profil</a>

            <section class="appointments-list-card">
                <h3>Tableau de bord de <?php echo htmlspecialchars($barber_details['name']); ?> (XP: <?php echo $barber_details['xp']; ?>)</h3>
                
                <h4>Vos prochains rendez-vous</h4>
                <?php if (empty($upcoming_appointments)): ?>
                    <p>Vous n'avez aucun rendez-vous à venir.</p>
                <?php else: ?>
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Date & Heure</th>
                                <th>Client</th>
                                <th>Prestation</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcoming_appointments as $rdv): ?>
                                <tr>
                                    <td data-label="Date & Heure"><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($rdv['reservation_time']))); ?></td>
                                    <td data-label="Client"><?php echo htmlspecialchars($rdv['client_name']); ?></td>
                                    <td data-label="Prestation"><?php echo htmlspecialchars($rdv['service_name']); ?></td>
                                    <td data-label="Statut"><?php echo htmlspecialchars(ucfirst($rdv['status'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <section class="quest-list-card">
                <h4>Vos tâches quotidiennes pour gagner de l'XP</h4>
                <p>Accomplissez une de ces tâches et soumettez-la pour validation par un administrateur.</p>

                <?php if (empty($available_quests)): ?>
                    <p>Bravo ! Vous n'avez aucune nouvelle tâche disponible pour le moment ou elles sont toutes en attente de validation.</p>
                <?php else: ?>
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Tâche (Prestation)</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($available_quests as $quest): ?>
                                <tr id="quest-row-<?php echo $quest['id']; ?>">
                                    <td data-label="Tâche"><?php echo htmlspecialchars($quest['name']); ?></td>
                                    <td data-label="Action">
                                        <button class="complete-quest-btn" data-quest-service-id="<?php echo $quest['id']; ?>" data-barber-id="<?php echo $barber_details['id']; ?>">
                                            Tâche terminée
                                        </button>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?>