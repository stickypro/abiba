<?php
// public/reservation2.php

// Inclure l'en-tête
include 'header.php';
require_once __DIR__ . '/../config/db.php';

// Récupérer les coiffeurs et les coiffures
$barbers = $pdo->query('SELECT id, name, photo_url, xp FROM barbers ORDER BY xp DESC')->fetchAll();
$categories = $pdo->query('SELECT id, name, image_url FROM service_categories ORDER BY name')->fetchAll();

// Gérer la présélection du barbier depuis l'URL (ex: index.php)
$preselected_barber_id = filter_input(INPUT_GET, 'barber_id', FILTER_VALIDATE_INT);
$preselected_barber_name = '';
if ($preselected_barber_id) {
    $stmt = $pdo->prepare("SELECT name FROM barbers WHERE id = ?");
    $stmt->execute([$preselected_barber_id]);
    $preselected_barber_name = $stmt->fetchColumn();
}

// Note: les services, barbiers, etc. seront chargés dynamiquement avec JavaScript
?>

<main>
e    <div class="container">
        <!-- NOUVELLE SECTION : Choix rapide du barbier -->
        <section id="quick-barber-choice" class="fade-in-section is-visible">
            <h2>Ou commencez par choisir votre barbier</h2>
            <div class="barber-list">
                <?php foreach ($barbers as $barber): ?>
                    <div class="barber-card">
                        <img class="barber-photo" src="/public/assets/images/<?php echo htmlspecialchars($barber['photo_url']); ?>" alt="<?php echo htmlspecialchars($barber['name']); ?>">
                        <div class="barber-overlay">
                            <h3><?php echo htmlspecialchars($barber['name']); ?></h3>
                            <p>XP: <?php echo htmlspecialchars($barber['xp']); ?></p>
                            <a href="#" class="choose-button" data-barber-id="<?php echo $barber['id']; ?>" data-barber-name="<?php echo htmlspecialchars($barber['name']); ?>">Choisir</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

    <div class="reservation-page-container">
        <div class="reservation-main reservation-box">
            <!-- NOUVELLE BARRE DE PROGRESSION -->
            <div class="progress-stepper">
                <button class="back-button" data-target-step="step-category" style="display: none;">&larr; Retour</button>
                <div class="progress-dots">
                    <div class="dot active" data-step="step-category"></div>
                    <div class="dot" data-step="step-service"></div>
                    <div class="dot" data-step="step-barber"></div>
                    <div class="dot" data-step="step-final"></div>
                </div>
            </div>
            <div class="reservation-flow">
                <!-- Étape 1: Catégories -->
                <div id="step-category" class="reservation-step active">
                    <h2>Choisissez une catégorie</h2>
                    <div class="catalogue-carousel">
                        <?php foreach ($categories as $category): ?>
                            <div class="catalogue-card" data-category-id="<?php echo $category['id']; ?>" data-category-name="<?php echo htmlspecialchars($category['name']); ?>">
                                <img src="/public/assets/images/<?php echo htmlspecialchars($category['image_url'] ?? 'default-category.jpg'); ?>" alt="<?php echo htmlspecialchars($category['name']); ?>" loading="lazy">
                                <div class="card-title">
                                    <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Étape 2: Services -->
                <div id="step-service" class="reservation-step">
                    <h2>Choisissez votre prestation</h2>
                    <div id="services-catalogue" class="catalogue-carousel"></div>
                </div>

                <!-- Étape 3: Barbiers -->
                <div id="step-barber" class="reservation-step">
                    <h2>Choisissez votre spécialiste</h2>
                    <div id="barbers-catalogue" class="catalogue-carousel"></div>
                </div>

                <!-- Étape 4: Formulaire final -->
                <div id="step-final" class="reservation-step">
                    <h2>Finalisez votre rendez-vous</h2>
                    <form id="reservation-form" method="POST">
                        <input type="hidden" name="service_id" id="final-service-id" value="">
                        <input type="hidden" name="barber_id" id="final-barber-id" value="<?php echo htmlspecialchars($preselected_barber_id ?? ''); ?>">

                        <label for="datetime-picker">Date et heure:</label>
                        <!-- Conteneur pour le champ de sélection de date -->
                        <div class="datetime-picker-container">
                            <input type="text" id="datetime-picker" name="reservation_time" class="button-like-input" placeholder="Choisissez une date et heure" readonly required>
                        </div>

                        <label for="name">Votre nom:</label>
                        <input type="text" id="name" name="client_name" required>

                        <label for="phone">Votre téléphone:</label>
                        <input type="tel" id="phone" name="client_phone" required>

                        <button type="submit">Confirmer la réservation</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- NOUVEAU : Panneau récapitulatif flottant pour mobile/tablette -->
        <div class="floating-summary">
            <button id="toggle-summary-btn">Voir le récapitulatif</button>
            <div class="reservation-summary-panel">
                <h3>Votre Rendez-vous</h3>
                <div id="summary-category" class="summary-item"></div>
                <div id="summary-service" class="summary-item"></div>
                <div id="summary-barber" class="summary-item">
                    <?php if ($preselected_barber_name): ?>
                        <span>Spécialiste</span> <?php echo htmlspecialchars($preselected_barber_name); ?>
                    <?php endif; ?>
                </div>
                <button id="close-summary-btn">Fermer</button>
            </div>
        </div>
    </div>
    </div>
</main> 

<?php
// Inclure le pied de page
include 'footer.php';
?>