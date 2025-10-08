<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-col footer-col-logo">
            <img src="/public/images/abiba.png" alt="Logo Abiba Barbershop" class="footer-logo">
            <p>L'art de la coiffure, une tradition familiale. Vivez une expérience unique où savoir-faire et tendances se rencontrent.</p>
        </div>
        <div class="footer-col">
            <h4>Navigation</h4>
            <ul class="footer-nav">
                <li><a href="/index.php?fastload=1">Accueil</a></li>
                <li><a href="/public/reservation_v2.php#quick-barber-choice-v2">Nos Barbiers</a></li>
                <li><a href="/index.php?fastload=1#contact">Contact</a></li>
                <li><a href="/public/reservation_v2.php">Réserver</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Contact</h4>
            <p>
                123 Boulevard du Mono, Lomé, Togo<br>
                <a href="https://wa.me/22890290081" target="_blank" rel="noopener noreferrer">
                    WhatsApp: +228 90 29 00 81
                </a>
            </p>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> dreamDev</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/fr.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<?php if (basename($_SERVER['PHP_SELF']) === 'reservation_v2.php'): ?>
    <script src="/public/reservation_v2.js" defer></script>
<?php elseif (basename($_SERVER['PHP_SELF']) === 'presentation.php'): ?>
    <script src="/public/presentation.js" defer></script>
<?php elseif (basename($_SERVER['PHP_SELF']) === 'admin.php'): ?>
    <script src="/public/admin.js" defer></script>
<?php elseif (basename($_SERVER['PHP_SELF']) === 'barber_quests.php'): ?>
    <script src="/public/barber_quests.js" defer></script>
<?php else: ?>
    <script src="/public/main.js" defer></script>
<?php endif; ?>
</body>
</html>