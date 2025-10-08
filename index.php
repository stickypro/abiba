<?php 
// index.php (à la racine)
// Inclure l'en-tête
include 'public/header.php'; 

// Inclure la connexion DB
require_once __DIR__ . '/config/db.php';

// Récupérer les coiffeurs
$stmt = $pdo->query('SELECT id, name, photo_url, xp FROM barbers ORDER BY xp DESC');
$barbers = $stmt->fetchAll();
?>

<!-- Écran de chargement -->
<div id="preloader">
    <img src="/public/images/abiba.png" alt="Logo Abiba" id="preloader-logo">
    <button id="enter-button">Appuyez pour commencer</button>
</div>

<!-- Contenu principal du site (initialement caché) -->
<div id="main-content">
    <main>
        <section id="home">
            <a href="/public/reservation_v2.php" class="home-cta-button">Prendre rendez-vous</a>
        </section>

        <div class="container">
            <section id="story">
                <div class="story-container">
                    <div class="story-text">
                        <h2>Notre Histoire</h2>
                        <p class="story-paragraph is-active" data-image-trigger="image-1">Chez Abiba, la coiffure est plus qu'un métier, c'est une passion familiale. Fondé en 2020, notre salon a pour mission de vous offrir une expérience unique où tradition et modernité se rencontrent.</p>
                        <p class="story-paragraph" data-image-trigger="image-2">Chaque coupe est une œuvre d'art, chaque client est un membre de notre famille. Nous croyons en l'importance de l'écoute pour créer un style qui vous définit vraiment.</p>
                        <p class="story-paragraph" data-image-trigger="image-3">Venez vivre l'expérience Abiba, où le savoir-faire artisanal rencontre les tendances actuelles dans une ambiance chaleureuse et accueillante.</p>
                    </div>
                    <div class="story-image">
                        <div class="story-image-inner">
                            <img src="/public/images/1.png" alt="Intérieur du salon Abiba" class="story-img is-active" id="image-1">
                            <img src="/public/images/2.png" alt="Barbier au travail" class="story-img" id="image-2">
                            <img src="/public/images/3.png" alt="Client satisfait" class="story-img" id="image-3">
                        </div>
                    </div>
                </div>
            </section>

            <section id="contact" class="fade-in-section">
                <h2>Nous Trouver</h2>
                <div class="contact-grid">
                    <div class="contact-info">
                        <p><strong>Adresse :</strong> Boulevard du Mono, Lomé, Togo</p>
                        <p><strong>WhatsApp :</strong> <a href="https://wa.me/22890290081">+228 90 29 00 81</a></p>
                        <p><strong>Horaires :</strong> Lundi - Samedi : 9h00 - 19h00</p>
                    </div>
                    <div class="map-container">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.6973596771018!2d1.2340994735017332!3d6.171261627159465!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x1023e30076bbabbf%3A0x5640915d0ef61426!2sABIBA%20COIFFURE!5e0!3m2!1sfr!2stg!4v1759702897934!5m2!1sfr!2stg" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                </div>
            </section>
        </div>
    </main>
</div>

<?php 
// Inclure le pied de page
include 'public/footer.php'; 
?>
