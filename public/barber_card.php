<?php // public/parts/barber_card.php ?>
<div class="barber-card">
    <img class="barber-photo" src="/abiba/public/assets/images/<?php echo htmlspecialchars($barber['photo_url']); ?>" alt="<?php echo htmlspecialchars($barber['name']); ?>">
    <div class="barber-overlay">
        <h3><?php echo htmlspecialchars($barber['name']); ?></h3>
        <p>XP: <?php echo htmlspecialchars($barber['xp']); ?></p>
        <a href="#reservation-v2-container" class="choose-button" data-barber-id="<?php echo $barber['id']; ?>" data-barber-name="<?php echo htmlspecialchars($barber['name']); ?>">Choisir</a>
    </div>
</div>