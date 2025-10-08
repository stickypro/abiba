// public/main.js
console.log("Abiba Barbershop JS Loaded");

function initPreloader() {
    const enterButton = document.getElementById('enter-button');
    const preloader = document.getElementById('preloader');
    
    // NOUVEAU : Gérer le chargement rapide sans animation
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('fastload') && preloader) {
        // On cache immédiatement le preloader et on affiche le contenu
        preloader.style.display = 'none';
        const mainContent = document.getElementById('main-content');
        if (mainContent) mainContent.style.opacity = '1';
        document.body.classList.add('site-loaded'); // Appliquer le thème clair

        // NOUVEAU : Puisque l'animation n'a pas lieu, on met manuellement le logo en fond.
        const homeSection = document.getElementById('home');
        if (homeSection) {
            // On applique le logo comme image de fond
            homeSection.style.backgroundImage = "url('/public/images/abiba.png')";
            homeSection.style.backgroundSize = "contain"; // 'contain' pour voir le logo en entier
            homeSection.style.backgroundRepeat = "no-repeat";
            homeSection.style.backgroundPosition = "center";
            // On rend le contenu de la section visible (le bouton "Prendre rendez-vous")
            homeSection.classList.add('content-visible');

            // NOUVEAU : On s'assure que le logo du header est visible
            const headerLogo = document.getElementById('header-logo');
            if (headerLogo) {
                headerLogo.style.opacity = '1';
            }
        }

        return; // On arrête l'exécution du reste de la logique du loader
    }
    
    const preloaderLogo = document.getElementById('preloader-logo');
    const mainContent = document.getElementById('main-content');
    const homeSection = document.getElementById('home');
    
    // Si les éléments du preloader n'existent pas (on n'est pas sur la page d'accueil), ne rien faire.
    if (!preloader || !enterButton || !preloaderLogo || !mainContent || !homeSection) {
        // Si on n'est pas sur la page d'accueil, on s'assure que le contenu est visible
        if (mainContent) mainContent.style.opacity = '1';
        return;
    }
    document.body.classList.add('preloader-active');
    enterButton.classList.add('visible');

    // On ajoute un écouteur d'événement sur le clic du bouton
    enterButton.addEventListener('click', () => {
        // On fait disparaître le bouton
        enterButton.style.opacity = '0';

        // On réactive le scroll de la page
        document.body.classList.remove('preloader-active');

        // On déclenche la transition de couleur du site vers le thème clair
        document.body.classList.add('site-loaded');

        // --- Calcul dynamique de l'animation ---

        // On récupère les dimensions et positions du logo et de la section de destination
        const logoRect = preloaderLogo.getBoundingClientRect();
        const homeRect = homeSection.getBoundingClientRect();

        // On calcule le facteur d'échelle et la translation nécessaire
        // Pour que le logo remplisse la section, on prend le plus grand ratio (largeur ou hauteur)
        const scale = Math.max(homeRect.width / logoRect.width, homeRect.height / logoRect.height) * 1.1; // *1.1 pour être sûr de couvrir
        
        // On calcule le déplacement pour centrer le logo sur la section
        const translateX = (homeRect.left + homeRect.width / 2) - (logoRect.left + logoRect.width / 2);
        const translateY = (homeRect.top + homeRect.height / 2) - (logoRect.top + logoRect.height / 2);

        // ASTUCE : On force le navigateur à calculer les styles actuels.
        // Cela garantit qu'il voit bien l'état "grayscale" AVANT d'appliquer la classe "site-loaded" qui retire le filtre.
        window.getComputedStyle(preloaderLogo).filter;
        // On applique la transformation CSS qui va déclencher la transition définie dans loader.css
        // NOUVEAU : On retire le filtre en même temps que la transformation pour que les deux animations se jouent.
        preloaderLogo.style.transform = `translate(${translateX}px, ${translateY}px) scale(${scale})`;

        // 3. On attend la fin de la belle animation du logo
        preloaderLogo.addEventListener('transitionend', () => {
            // --- NOUVELLE APPROCHE : On ne touche plus au logo ---
            // Le logo reste exactement où il est, avec son zoom.
            // On va simplement faire passer le contenu par-dessus.

            // On fait disparaître le preloader (le fond noir) en fondu
            preloader.classList.add('preloader-fade-out');

            // On fait apparaître le contenu principal SANS transition pour que le logo reste visible
            mainContent.style.transition = 'none';
            mainContent.classList.add('visible');

            // On utilise un court délai pour laisser le temps au DOM de se mettre à jour,
            // puis on déclenche l'apparition du contenu de la section #home.
            setTimeout(() => homeSection.classList.add('content-visible'), 50);

            // Une fois le fond disparu, on place le preloader (qui contient notre logo zoomé)
            // derrière le contenu principal. Le logo ne bouge pas et ne disparaît pas.
            preloader.addEventListener('transitionend', () => {
                if (preloader) {
                    preloader.style.zIndex = -1;
                    // On désactive la transition sur le logo pour un parallaxe parfaitement fluide.
                    if (preloaderLogo) preloaderLogo.style.transition = 'none';
                }
            }, { once: true }); 

        }, { once: true });
    });
}

// L'événement 'load' attend que tout (y compris les images) soit chargé.
// C'est crucial pour que les calculs de taille et de position de l'animation soient corrects.
window.addEventListener('load', initPreloader);

document.addEventListener('DOMContentLoaded', function () {

// --- EFFET PARALLAXE SUR LE LOGO AU SCROLL ---
let initialTransform = ''; // Variable pour stocker la transformation initiale

window.addEventListener('scroll', () => {
    const preloaderLogo = document.getElementById('preloader-logo');
    const headerLogo = document.getElementById('header-logo');
    const preloader = document.getElementById('preloader');

    // On ne gère le parallaxe et la visibilité du logo que sur la page d'accueil
    if (!document.body.classList.contains('is-home-page')) return;

    if (preloaderLogo && preloader && preloader.style.zIndex === '-1' && preloaderLogo.style.transition === 'none') {
        if (initialTransform === '') {
            initialTransform = preloaderLogo.style.transform;
        }

        // --- Logique du Parallaxe ---
        // On récupère la valeur de défilement vertical
        const scrollY = window.scrollY;
        // On applique une translation verticale à une vitesse réduite (30% de la vitesse de défilement)
        requestAnimationFrame(() => {
            preloaderLogo.style.transform = `${initialTransform} translateY(${-scrollY * 0.3}px)`;

            // --- NOUVELLE Logique d'affichage du logo miniature ---
            const preloaderLogoRect = preloaderLogo.getBoundingClientRect();
            // Si le bas du grand logo est au-dessus du haut de l'écran, on affiche le petit.
            if (preloaderLogoRect.bottom < 0) {
                headerLogo.style.opacity = '1';
            } else {
                headerLogo.style.opacity = '0';
            }
        });
    }
});

// --- EFFET SCROLLYTELLING POUR LA SECTION HISTOIRE ---

// Variables pour le lissage de l'animation
let targetScroll = 0;
let currentScroll = 0;
const lerpFactor = 0.08; // Facteur de lissage (plus il est petit, plus c'est lisse)

function updateScrollytelling() {
    // Lissage : on déplace `currentScroll` vers `targetScroll` progressivement
    currentScroll += (targetScroll - currentScroll) * lerpFactor;

    const storySection = document.getElementById('story');
    if (!storySection) return;

    const storyParagraphs = document.querySelectorAll('.story-paragraph');
    const storyImages = document.querySelectorAll('.story-img');
    const numScenes = storyParagraphs.length;

    const storyRect = storySection.getBoundingClientRect();

    // Calcul de la progression du scroll (de 0 à 1)
    const scrollProgress = currentScroll / (storySection.scrollHeight - window.innerHeight);

    // On s'assure que la progression reste entre 0 et 1
    const clampedProgress = Math.max(0, Math.min(1, scrollProgress));

    // Détermination de la scène active
    let activeSceneIndex = Math.floor(clampedProgress * numScenes);
    activeSceneIndex = Math.min(numScenes - 1, activeSceneIndex);

    // Mise à jour de l'image et du paragraphe actif
    storyParagraphs.forEach((p, index) => {
        p.style.display = (index === activeSceneIndex) ? 'block' : 'none';
    });
    storyImages.forEach((img) => {
        img.classList.toggle('is-active', (img.id === storyParagraphs[activeSceneIndex].dataset.imageTrigger));
    });

    // Calcul de la progression à l'intérieur de la scène active
    const sceneDuration = 1 / numScenes;
    const progressInScene = (clampedProgress - (activeSceneIndex * sceneDuration)) / sceneDuration;

    const activeParagraph = storyParagraphs[activeSceneIndex];
    if (!activeParagraph) return;

    // Animation du défilement du texte
   // Animation du défilement du texte
    // Pour la dernière scène, on fait défiler le texte jusqu'au centre et on l'y arrête.
    // Pour les autres scènes, le texte défile complètement.

    let textScroll;
    if (activeSceneIndex === numScenes - 1) {
        // Pour la dernière scène, on fait défiler le texte jusqu'au centre et on l'y arrête.
        const endPosition = 50; // Position finale en % (50% = centré)
        textScroll = 100 - (progressInScene * (100 - endPosition));
        textScroll = Math.max(endPosition, textScroll); // Empêche le texte de remonter plus haut
    } else {
        // Pour les autres scènes, le texte défile complètement.
        textScroll = 100 - (progressInScene * (100 + activeParagraph.clientHeight / window.innerHeight * 100));
    }
    activeParagraph.style.top = `${textScroll}%`;

    // Révélation des lettres
    const letters = activeParagraph.querySelectorAll('.letter');
    const lettersToShow = Math.floor(progressInScene * letters.length);
    letters.forEach((letter, index) => {
        letter.classList.toggle('is-visible', index <= lettersToShow);
    });

    // On continue d'animer
    requestAnimationFrame(updateScrollytelling);
}

// On lance la boucle d'animation
requestAnimationFrame(updateScrollytelling);

// On met à jour la cible du scroll uniquement quand l'utilisateur défile
window.addEventListener('scroll', () => {
    const storySection = document.getElementById('story');
    if (!storySection) return;
    const storyRect = storySection.getBoundingClientRect();
    targetScroll = -storyRect.top;
});

    const servicesContainer = document.getElementById('services-container');
    const serviceSelect = document.getElementById('service-select');
    const barbersContainer = document.getElementById('barbers-container');
    const barberSelect = document.getElementById('barber-select');
    const finalStepContainer = document.getElementById('final-step-container');

    // --- ANIMATION DES SECTIONS AU SCROLL ---
    const sectionsToFadeIn = document.querySelectorAll('.fade-in-section');
    const sectionObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target); // On n'anime qu'une seule fois
            }
        });
    }, { threshold: 0.1 }); // L'animation se déclenche quand 10% de la section est visible

    sectionsToFadeIn.forEach(section => {
        sectionObserver.observe(section);
    });

    // --- MASQUER LA NAVBAR SUR LA SECTION BARBIERS ---
    const barbersSection = document.getElementById('barbers');
    const headerContainer = document.querySelector('.header-container');

    if (barbersSection && headerContainer) {
        const navObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                // Si la section des barbiers est visible à l'écran
                if (entry.isIntersecting) {
                    headerContainer.classList.add('is-hidden');
                } else {
                    headerContainer.classList.remove('is-hidden');
                }
            });
        }, { 
            rootMargin: "-100px 0px 0px 0px" // Se déclenche 100px après le début de la section
        });
        navObserver.observe(barbersSection);
    }

    // --- LOGIQUE DU MENU BURGER ---
    const burgerMenu = document.getElementById('burger-menu');
    const mainNav = document.getElementById('main-nav');
    const overlay = document.getElementById('mobile-nav-overlay');

    burgerMenu.addEventListener('click', () => {
        document.body.classList.toggle('nav-open');
    });
    overlay.addEventListener('click', () => document.body.classList.remove('nav-open'));

    // --- NOUVELLE LOGIQUE DE RÉSERVATION PAR CATALOGUE ---
    const reservationFlow = document.querySelector('.reservation-flow');
    if (!reservationFlow) {
        return;
    }

    // NOUVEAU : Fonction pour ajuster la hauteur du conteneur de réservation
    function adjustReservationBoxHeight() {
        const reservationBox = document.querySelector('.reservation-box');
        const activeStep = document.querySelector('.reservation-step.active');
        if (!reservationBox || !activeStep) return;

        const carousel = activeStep.querySelector('.catalogue-carousel');
        if (!carousel) return;

        const firstCard = carousel.querySelector('.catalogue-card');
        if (!firstCard) return;

        // On calcule la hauteur nécessaire :
        // Hauteur de la carte + padding haut/bas du carrousel + hauteur du titre + hauteur de la barre de progression + un peu d'espace
        const cardHeight = firstCard.offsetHeight;
        const titleHeight = activeStep.querySelector('h2')?.offsetHeight || 0;
        const stepperHeight = document.querySelector('.progress-stepper')?.offsetHeight || 0;
        
        // On ajoute des marges et paddings pour l'aération (valeurs en pixels)
        const totalHeight = cardHeight + titleHeight + stepperHeight + 80; // 80px d'aération

        reservationBox.style.minHeight = `${totalHeight}px`;
    }


    // NOUVEAU : Scroll automatique si un barbier est présélectionné via l'URL
    if (new URLSearchParams(window.location.search).has('barber_id') || window.location.hash === '#quick-barber-choice') {
        const reservationContainer = document.querySelector('.reservation-page-container');
        if (reservationContainer) {
            setTimeout(() => {
                document.getElementById('quick-barber-choice').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 100);
        }
    }

    const steps = document.querySelectorAll('.reservation-step');
    const finalServiceIdInput = document.getElementById('final-service-id');
    const finalBarberIdInput = document.getElementById('final-barber-id');
    const stepIndicators = document.querySelectorAll('.step-indicator');

    // Objet pour stocker les sélections
    let selection = {
        category: '',
        service: '',
        // On initialise le barbier si il est déjà dans le résumé (via PHP)
        barber: document.getElementById('summary-barber').textContent.trim().replace('Spécialiste ', '') || ''
    };

    function goToStep(stepId) {
        steps.forEach(step => {
            step.classList.toggle('active', step.id === stepId);
        });
        // Mettre à jour l'indicateur de progression
        stepIndicators.forEach(indicator => {
            indicator.classList.toggle('active', indicator.dataset.step === stepId);
        });

        // On ajuste la hauteur à chaque changement d'étape
        setTimeout(adjustReservationBoxHeight, 50); // Petit délai pour s'assurer que le contenu est visible
    }

    function updateSummary() {
        document.getElementById('summary-category').innerHTML = selection.category ? `<span>Catégorie</span> ${selection.category}` : '';
        document.getElementById('summary-service').innerHTML = selection.service ? `<span>Prestation</span> ${selection.service}` : '';
        document.getElementById('summary-barber').innerHTML = selection.barber ? `<span>Spécialiste</span> ${selection.barber}` : '';
    }

    // Navigation Étape 1 (Catégories) -> Étape 2 (Services)
    document.querySelectorAll('.catalogue-card[data-category-id]').forEach(card => {
        card.addEventListener('click', () => {
            const categoryId = card.dataset.categoryId;
            selection.category = card.dataset.categoryName;
            updateSummary();

            const servicesCatalogue = document.getElementById('services-catalogue');
            servicesCatalogue.innerHTML = '<p>Chargement...</p>';
            goToStep('step-service');

            fetch(`/src/get_services.php?category_id=${categoryId}`)
                .then(response => response.json())
                .then(services => {
                    servicesCatalogue.innerHTML = '';
                    services.forEach(service => {
                        const serviceCard = `
                            <div class="catalogue-card" data-service-id="${service.id}" data-service-name="${service.name} (${service.price} FCFA)">
                                <img src="/public/assets/images/${service.image_url ?? 'default-service.jpg'}" alt="${service.name}">
                                <div class="card-title">
                                    <h3>${service.name} (${service.price} FCFA)</h3>
                                </div>
                            </div>
                        `;
                        servicesCatalogue.innerHTML += serviceCard;
                    });
                    addServiceCardListeners();
                    // Ajuster la hauteur une fois les nouvelles cartes chargées
                    setTimeout(adjustReservationBoxHeight, 50);
                });
        });
    });


    // Navigation Étape 2 (Services) -> Étape 3 (Barbiers)
    function addServiceCardListeners() {
        document.querySelectorAll('#services-catalogue .catalogue-card').forEach(card => {
            card.addEventListener('click', () => {
                const serviceId = card.dataset.serviceId;
                selection.service = card.dataset.serviceName;
                updateSummary();
                finalServiceIdInput.value = serviceId; // Stocker l'ID du service
    
                // VÉRIFICATION : Un barbier est-il déjà choisi ?
                if (finalBarberIdInput.value) {
                    // OUI, on saute l'étape du choix du spécialiste
                    goToStep('step-final');
                } else {
                    // NON, on procède normalement à l'étape 3
                    const barbersCatalogue = document.getElementById('barbers-catalogue');
                    barbersCatalogue.innerHTML = '<p>Chargement...</p>';
                    goToStep('step-barber');
    
                    fetch(`/src/get_barbers.php?service_id=${serviceId}`)
                        .then(response => response.json())
                        .then(barbers => {
                            barbersCatalogue.innerHTML = '';
                            barbers.forEach(barber => {
                                const barberCard = `
                                    <div class="catalogue-card" data-barber-id="${barber.id}" data-barber-name="${barber.name}">
                                        <img src="/public/assets/images/${barber.photo_url ?? 'default-barber.jpg'}" alt="${barber.name}">
                                        <div class="card-title">
                                            <h3>${barber.name}</h3>
                                        </div>
                                    </div>
                                `;
                                barbersCatalogue.innerHTML += barberCard;
                            });
                            addBarberCardListeners();
                            // Ajuster la hauteur une fois les nouvelles cartes chargées
                            setTimeout(adjustReservationBoxHeight, 50);
                        });
                }
            });
        });
    }

    // NOUVEAU : Gestion du clic sur les cartes de barbier en haut de la page de réservation
    document.querySelectorAll('#quick-barber-choice .choose-button').forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault(); // Empêche le lien de remonter la page
            const barberId = button.dataset.barberId;
            const barberName = button.dataset.barberName;

            // Mettre à jour la sélection et le résumé
            selection.barber = barberName;
            finalBarberIdInput.value = barberId;
            updateSummary();

            // Faire défiler l'utilisateur vers le début du processus de réservation
            const reservationContainer = document.querySelector('.reservation-page-container');
            if (reservationContainer) {
                reservationContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // Navigation Étape 3 (Barbiers) -> Étape 4 (Formulaire final)
    function addBarberCardListeners() {
        document.querySelectorAll('#barbers-catalogue .catalogue-card').forEach(card => {
            card.addEventListener('click', () => {
                const barberId = card.dataset.barberId;
                selection.barber = card.dataset.barberName;
                updateSummary();
                finalBarberIdInput.value = barberId; // Stocker l'ID du barbier
                goToStep('step-final');
            });
        });
    }

    // Gestion des boutons "Retour"
    document.querySelectorAll('.back-button').forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault();
            // Réinitialiser les sélections suivantes quand on retourne en arrière
            let targetStep = button.dataset.targetStep;

            if (button.dataset.targetStep === 'step-service') {
                selection.barber = '';
            }
            if (button.dataset.targetStep === 'step-category') {
                selection.service = '';
                selection.barber = '';
            }
            // Si on est à l'étape finale et qu'un barbier était présélectionné,
            // le bouton "Retour" doit nous ramener à l'étape des services, pas des barbiers.
            if (targetStep === 'step-barber' && finalBarberIdInput.value) {
                targetStep = 'step-service';
            }
            updateSummary();
            goToStep(targetStep);
        });
    });

    // --- INITIALISATION DE FLATPCIKR POUR LE CALENDRIER ---
    const datetimePickerInput = document.getElementById('datetime-picker');

    if (datetimePickerInput) {
        // On s'assure que la traduction française est chargée
        flatpickr.localize(flatpickr.l10ns.fr);

        // On initialise flatpickr directement sur le champ de saisie pour un affichage en pop-up
        flatpickr(datetimePickerInput, {
            // 'inline: true' est retiré pour obtenir le mode pop-up
            dateFormat: "Y-m-d H:i", // Format pour le serveur
            enableTime: true, // Activer la sélection de l'heure
            minDate: "today", // On ne peut pas réserver dans le passé
            time_24hr: true, // Format 24h
            minuteIncrement: 15, // Sauts de 15 minutes
            // --- AMÉLIORATIONS POUR L'ACCESSIBILITÉ ---
            // Permet la saisie manuelle de la date/heure dans le calendrier, une alternative aux flèches.
            allowInput: true, 
            // Formate la date pour qu'elle soit lue de manière plus naturelle par les lecteurs d'écran.
            ariaDateFormat: "d F Y, H heures i",
        });

        // Ajustement initial de la hauteur au chargement de la page
        adjustReservationBoxHeight();
        window.addEventListener('resize', adjustReservationBoxHeight); // Et au redimensionnement
    }


    // Soumission du formulaire final
    const reservationForm = document.getElementById('reservation-form');
    if (reservationForm) {
        reservationForm.addEventListener('submit', function(event) {
        event.preventDefault();
        const submitButton = this.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        submitButton.textContent = 'Envoi en cours...';
        const formData = new FormData(this);

        fetch('/src/handle_reservation.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // --- NOUVELLE LOGIQUE WHATSAPP ---
                const clientName = formData.get('client_name');
                const reservationTime = formData.get('reservation_time');
                const serviceName = selection.service.split(' (')[0]; // On enlève le prix
                const barberName = selection.barber;

                // Construction du message
                let message = `Bonjour, je suis ${clientName}.\n\n`;
                message += `Je viens de confirmer ma réservation pour le *${reservationTime}*.\n\n`;
                message += `*Récapitulatif :*\n`;
                message += `- Prestation : ${serviceName}\n`;
                message += `- Spécialiste : ${barberName}\n\n`;
                message += `Merci !`;

                // Encodage du message pour l'URL
                const encodedMessage = encodeURIComponent(message);
                const whatsappNumber = "22899660485"; // Numéro de téléphone avec l'indicatif pays, sans le '+'
                const whatsappUrl = `https://wa.me/${whatsappNumber}?text=${encodedMessage}`;

                // Redirection vers WhatsApp
                window.location.href = whatsappUrl;
            } else {
                alert('Erreur : ' + data.message); // Afficher le message d'erreur
            }
        })
        .catch(error => {
            console.error('Erreur lors de la soumission du formulaire:', error);
            alert('Une erreur technique est survenue. Veuillez réessayer.');
        })
        .finally(() => {
            // Réactiver le bouton dans tous les cas
            submitButton.disabled = false;
            submitButton.textContent = 'Confirmer la réservation';
        });
    });
    }
});