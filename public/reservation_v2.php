<?php
// public/reservation_v2.php
include 'header.php';
require_once __DIR__ . '/../config/db.php';

// Gérer la présélection du barbier depuis l'URL
$preselected_barber_id = filter_input(INPUT_GET, 'barber_id', FILTER_VALIDATE_INT);

// Récupérer les données initiales
$barbers = $pdo->query('SELECT id, name, photo_url, xp FROM barbers ORDER BY xp DESC')->fetchAll();

if ($preselected_barber_id) {
    // Si un barbier est présélectionné, on ne charge que les catégories qu'il peut servir.
    $stmt = $pdo->prepare("
        SELECT DISTINCT c.id, c.name, c.image_url
        FROM service_categories c
        JOIN services s ON c.id = s.category_id
        JOIN barber_services bs ON s.id = bs.service_id
        WHERE bs.barber_id = ? ORDER BY c.name
    ");
    $stmt->execute([$preselected_barber_id]);
    $categories = $stmt->fetchAll();
} else {
    // Sinon, on charge toutes les catégories.
    $categories = $pdo->query('SELECT id, name, image_url FROM service_categories ORDER BY name')->fetchAll();
}
?>

<main>
    <div class="container">
        <!-- NOUVEAU : Section de choix rapide des barbiers -->
        <section id="quick-barber-choice-v2" class="fade-in-section is-visible">
            <h2>Commencez par choisir votre barbier</h2>
            <div class="barber-list">
                <?php foreach ($barbers as $barber): ?>
                    <?php include 'parts/barber_card.php'; // On inclut la carte barbier réutilisable ?>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="reservation-v2-container">
            <header class="reservation-v2-header">
                <!-- NOUVEAU : Bouton Retour -->
                <button id="v2-back-button" style="display: none;">&larr; Retour</button>
                <h2>Composez votre rendez-vous</h2>
                <p>Sélectionnez une catégorie pour commencer.</p>

                <!-- NOUVEAU : Panneau de recherche -->
                <div class="search-panel">
                    <input type="text" id="main-search-input" placeholder="Rechercher une prestation ou une catégorie...">
                    <div id="search-results-container" class="search-results is-hidden"></div>
                </div>

            </header>

            <div class="reservation-v2-grid">
                <!-- Colonne 1: Catégories -->
                <div id="col-categories" class="reservation-v2-col">
                    <h3>1. Catégorie</h3>
                    <div class="item-list">
                        <?php foreach ($categories as $cat): ?>
                            <div class="item-card" data-category-id="<?php echo $cat['id']; ?>" data-category-name="<?php echo htmlspecialchars($cat['name']); ?>">
                                <img src="/public/assets/images/<?php echo htmlspecialchars($cat['image_url'] ?? 'default-category.jpg'); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>">
                                <div class="item-card-title"><?php echo htmlspecialchars($cat['name']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Colonne 2: Prestations -->
                <div id="col-services" class="reservation-v2-col is-disabled">
                    <h3>2. Prestation</h3>
                    <div class="item-list" id="services-list">
                        <!-- Contenu chargé par JS -->
                        <div class="placeholder">Veuillez choisir une catégorie.</div>
                    </div>
                </div>

                <!-- Colonne 3: Spécialistes -->
                <div id="col-barbers" class="reservation-v2-col is-disabled">
                    <h3>3. Spécialiste</h3>
                    <div class="item-list" id="barbers-list">
                        <!-- Contenu chargé par JS -->
                        <div class="placeholder">Veuillez choisir une prestation.</div>
                    </div>
                </div>

                <!-- Colonne 4: Formulaire Final -->
                <div id="col-final" class="reservation-v2-col is-disabled">
                    <h3>4. Vos informations</h3>
                    <div id="final-form-container">
                        <div class="summary-recap">
                            <h4>Récapitulatif</h4>
                            <p id="recap-service"><strong>Prestation :</strong> <span>-</span></p>
                            <p id="recap-barber"><strong>Spécialiste :</strong> <span>-</span></p>
                        </div>

                        <form id="reservation-v2-form" method="POST">
                            <input type="hidden" name="service_id" id="final-service-id" value="">
                            <input type="hidden" name="barber_id" id="final-barber-id" value="<?php echo htmlspecialchars($preselected_barber_id ?? ''); ?>">

                            <div class="form-group">
                                <label for="datetime-picker">Date et heure</label>
                                <input type="text" id="datetime-picker" name="reservation_time" placeholder="Choisissez un créneau" readonly required>
                            </div>

                            <div class="form-group">
                                <label for="client-name">Votre nom complet</label>
                                <input type="text" id="client-name" name="client_name" required>
                            </div>

                            <div class="form-group">
                                <label for="client-phone">Votre téléphone</label>
                                <input type="tel" id="client-phone" name="client_phone" required>
                            </div>

                            <button type="submit">Confirmer et envoyer sur WhatsApp</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- NOUVEAU : Fenêtre modale pour la sélection des prestations -->
<div id="service-modal" class="modal-overlay is-hidden">
    <div class="modal-content">
        <header class="modal-header">
            <button id="modal-back-btn" class="modal-back-button" style="display: none;">&larr; Retour</button>
            <h3 id="modal-title">Choisissez une prestation</h3>
            <button id="modal-close-btn" class="close-button" aria-label="Fermer">&times;</button>
        </header>
        <div class="modal-body">
            <div id="modal-item-list" class="item-list">
                <!-- Les prestations seront chargées ici par JavaScript -->
            </div>
        </div>
    </div>
</div>

<?php
include 'footer.php';
?>