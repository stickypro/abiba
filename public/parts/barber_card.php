<?php
// public/parts/barber_card.php

// On détermine le chemin du lien en fonction de la page actuelle.
$currentPage = basename($_SERVER['PHP_SELF']);
$linkHref = ($currentPage === 'reservation_v2.php')
    ? '#col-categories' // Si on est sur la page de résa, on fait un scroll doux vers le début du processus.
    : '/public/reservation_v2.php?barber_id=' . $barber['id']; // Sinon, on redirige vers la page de résa avec l'ID.
?>
<div class="barber-card">
    <img class="barber-photo" src="/public/assets/images/<?php echo htmlspecialchars($barber['photo_url']); ?>" alt="<?php echo htmlspecialchars($barber['name']); ?>">
    <div class="barber-overlay">
        <h3><?php echo htmlspecialchars($barber['name']); ?></h3>
        <p>XP: <?php echo htmlspecialchars($barber['xp']); ?></p>
        <a href="<?php echo $linkHref; ?>" class="choose-button" data-barber-id="<?php echo $barber['id']; ?>" data-barber-name="<?php echo htmlspecialchars($barber['name']); ?>">Choisir</a>
    </div>
</div>