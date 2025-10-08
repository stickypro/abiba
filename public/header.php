<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Abiba Barbershop</title>
    <link rel="stylesheet" href="/public/loader.css">
    <link rel="stylesheet" href="/public/style.css" media="print" onload="this.media='all'">
    <?php if (basename($_SERVER['PHP_SELF']) === 'reservation_v2.php'): ?>
        <link rel="stylesheet" href="/public/reservation_v2.css" media="print" onload="this.media='all'">
    <?php elseif (basename($_SERVER['PHP_SELF']) === 'presentation.php'): ?>
        <link rel="stylesheet" href="/public/presentation.css" media="print" onload="this.media='all'">
    <?php endif; ?>
    <!-- Ajout de Flatpickr pour le calendrier -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" media="print" onload="this.media='all'">
    <!-- Les scripts seront chargés en bas de page pour ne pas bloquer le rendu -->
</head>
<body class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'is-home-page' : ''; ?>">
    <!-- Overlay pour le menu mobile --> 
    <div id="mobile-nav-overlay"></div>

    <div class="header-container">
        <header>
            <a href="/index.php" class="logo"><img id="header-logo" src="/public/images/abiba.png" alt="Logo Abiba"></a>
            <?php // On n'affiche la navigation que si on n'est PAS sur les pages de réservation (anciennes)
            if (!in_array(basename($_SERVER['PHP_SELF']), ['reservation.php', 'reservation2.php'])): ?>
                <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
                <nav id="main-nav">
                    <?php if ($currentPage !== 'index.php' || dirname($_SERVER['SCRIPT_NAME']) !== '/'): ?>
                        <a href="/index.php?fastload=1">Accueil</a>
                        <a href="/index.php?fastload=1#contact">Contact</a>
                    <?php endif; ?>

                    <?php if ($currentPage !== 'barber_quests.php'): ?>
                        <a href="/public/barber_quests.php">Espace Barbier</a> 
                    <?php endif; ?>

                    <?php if ($currentPage !== 'admin.php'): ?>
                        <a href="/public/admin.php">Admin</a> 
                    <?php endif; ?>

                    <?php if ($currentPage !== 'reservation_v2.php'): ?>
                        <a href="/public/reservation_v2.php" class="cta-button">Réserver</a>
                    <?php endif; ?>
                </nav>
                <button id="burger-menu" aria-label="Ouvrir le menu"><span></span><span></span><span></span></button>
            <?php endif; ?>
        </header>
    </div>