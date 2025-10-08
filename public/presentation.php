<?php
// public/presentation.php
include 'header.php';
require_once __DIR__ . '/../config/db.php';

// Récupérer les coiffeurs
$stmt = $pdo->query('SELECT id, name, photo_url, xp FROM barbers ORDER BY xp DESC');
$barbers_by_xp = $stmt->fetchAll();

// NOUVEAU : Récupérer les 5 prochains rendez-vous
$appointments_stmt = $pdo->query("
    SELECT r.reservation_time, c.name AS client_name, b.name AS barber_name
    FROM reservations r
    JOIN clients c ON r.client_id = c.id
    JOIN barbers b ON r.barber_id = b.id
    WHERE r.reservation_time >= NOW() AND r.status = 'confirmed'
    ORDER BY r.reservation_time ASC
    LIMIT 5
");
$upcoming_appointments = $appointments_stmt->fetchAll();
?>

<div class="presentation-container">
    <div class="presentation-wrapper">
        <!-- Slide 1: Bienvenue -->
        <div class="presentation-slide welcome-slide is-active">
            <div class="slide-content">
                <h1 class="slide-title" data-text-split>Bienvenue chez</h1>
                <img src="/abiba/public/images/abiba.png" alt="Logo Abiba Barbershop" class="welcome-logo">
            </div>
        </div>

        <!-- Slides pour chaque barbier -->
        <?php foreach ($barbers_by_xp as $barber): ?>
        <div class="presentation-slide barber-slide">
            <div class="slide-background" style="background-image: url('/abiba/public/assets/images/<?php echo htmlspecialchars($barber['photo_url']); ?>');"></div>
            <div class="slide-content">
                <h2 class="slide-title" data-text-split><?php echo htmlspecialchars($barber['name']); ?></h2>
                <p class="slide-subtitle">Expert Barbier - <?php echo htmlspecialchars($barber['xp']); ?> XP</p>
                <a href="/abiba/public/reservation_v2.php?barber_id=<?php echo $barber['id']; ?>" class="slide-cta">Le choisir</a>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- NOUVEAU : Slide Classement XP -->
        <div class="presentation-slide ranking-slide">
            <div class="slide-content">
                <h2 class="slide-title" data-text-split>Classement</h2>
                <ol class="ranking-list">
                    <?php foreach (array_slice($barbers_by_xp, 0, 3) as $index => $barber): ?>
                        <li class="ranking-item">
                            <span class="rank-number">#<?php echo $index + 1; ?></span>
                            <img src="/abiba/public/assets/images/<?php echo htmlspecialchars($barber['photo_url']); ?>" alt="<?php echo htmlspecialchars($barber['name']); ?>" class="rank-photo">
                            <span class="rank-name"><?php echo htmlspecialchars($barber['name']); ?></span>
                            <span class="rank-xp"><?php echo htmlspecialchars($barber['xp']); ?> XP</span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>

        <!-- NOUVEAU : Slide Prochains Rendez-vous -->
        <div class="presentation-slide appointments-slide">
            <div class="slide-content">
                <h2 class="slide-title" data-text-split>Prochains RDV</h2>
                <div class="appointments-table-container">
                    <table class="appointments-table">
                        <tbody>
                            <?php if (empty($upcoming_appointments)): ?>
                                <tr>
                                    <td colspan="4" class="no-appointments">Aucun rendez-vous à venir.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($upcoming_appointments as $rdv): ?>
                                    <tr class="appointment-row">
                                        <td class="appointment-date"><?php echo date('d/m', strtotime($rdv['reservation_time'])); ?></td>
                                        <td class="appointment-time"><?php echo date('H:i', strtotime($rdv['reservation_time'])); ?></td>
                                        <td class="appointment-client"><?php echo htmlspecialchars($rdv['client_name']); ?></td>
                                        <td class="appointment-barber">avec <?php echo htmlspecialchars($rdv['barber_name']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Slide Final: Réservation -->
        <div class="presentation-slide reservation-slide">
            <div class="slide-content">
                <h2 class="slide-title" data-text-split>Prêt à relever le défi ?</h2>
                <p class="slide-subtitle">Prenez maintenant un RDV sur abiba.tg pour augmenter les XP de vos coiffeurs.</p>
                <a href="/abiba/public/reservation_v2.php" class="slide-cta">Je réserve !</a>
            </div>
        </div>
    </div>

    <!-- Indicateurs de navigation -->
    <div class="presentation-dots"></div>
</div>

<?php
include 'footer.php';
?>