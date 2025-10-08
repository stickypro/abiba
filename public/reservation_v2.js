// public/reservation_v2.js
document.addEventListener('DOMContentLoaded', function() {
    const container = document.querySelector('.reservation-v2-container');
    if (!container) return; // Ne rien faire si on n'est pas sur la bonne page

    const cols = {
        categories: document.getElementById('col-categories'),
        services: document.getElementById('col-services'),
        barbers: document.getElementById('col-barbers'),
        final: document.getElementById('col-final'),
    };

    const lists = {
        services: document.getElementById('services-list'),
        barbers: document.getElementById('barbers-list'),
    };

    const recaps = {
        service: document.querySelector('#recap-service span'),
        barber: document.querySelector('#recap-barber span'),
    };

    const finalInputs = {
        service: document.getElementById('final-service-id'),
        barber: document.getElementById('final-barber-id'),
    };

    let selection = {
        serviceName: '',
        barberName: '',
        barberId: document.getElementById('final-barber-id').value || null,
    };

    // NOUVEAU : Éléments de la modale
    const modal = document.getElementById('service-modal');
    const modalList = document.getElementById('modal-item-list');
    const modalCloseBtn = document.getElementById('modal-close-btn');
    const modalBackBtn = document.getElementById('modal-back-btn');
    const modalTitle = document.getElementById('modal-title');

    // NOUVEAU : Éléments de la recherche
    const searchInput = document.getElementById('main-search-input');
    const searchResultsContainer = document.getElementById('search-results-container');
    let allSearchableItems = [];


    function resetColumn(col) {
        col.classList.add('is-disabled');
         const itemList = col.querySelector('.item-list');
        if (itemList) {
            itemList.innerHTML = `<div class="placeholder">${itemList.dataset.placeholder || '...'}</div>`;
        }
    }

    function activateColumn(col) {
        col.classList.remove('is-disabled');
    }

    function highlightSelection(listContainer, clickedItem) {
        listContainer.querySelectorAll('.item-button, .item-card').forEach(item => item.classList.remove('is-selected'));
        clickedItem.classList.add('is-selected');
    }

    function showBackButton(targetColId) {
        const backButton = document.getElementById('v2-back-button');
        backButton.style.display = targetColId ? 'inline-block' : 'none';
        if (targetColId) {
            backButton.dataset.targetCol = targetColId;
        }
    }

    // Étape 1: Clic sur une catégorie
    cols.categories.querySelectorAll('.item-card').forEach(card => {
        card.addEventListener('click', () => {
            const categoryId = card.dataset.categoryId;
            highlightSelection(cols.categories, card);

            resetColumn(cols.services);
            resetColumn(cols.barbers);
            resetColumn(cols.final);

            // NOUVEAU : Logique pour ouvrir la modale
            modalTitle.textContent = `Prestations pour "${card.dataset.categoryName}"`;
            modalList.innerHTML = '<div class="placeholder">Chargement...</div>';
            modal.classList.remove('is-hidden');
            modalBackBtn.style.display = 'none'; // Pas de retour à la première étape de la modale

            // On désactive le scroll de l'arrière-plan
            document.body.style.overflow = 'hidden';

            // NOUVEAU : On vérifie si un barbier est déjà sélectionné pour filtrer les services
            const barberIdQuery = selection.barberId ? `&barber_id=${selection.barberId}` : '';

            // et on n'affiche plus la colonne des services dans la grille.
            
            fetch(`/src/get_services.php?category_id=${categoryId}${barberIdQuery}`)
                .then(response => response.json())
                .then(services => {
                    modalList.innerHTML = ''; // CORRECTION : On cible la liste de la modale
                    services.forEach(service => {
                        const serviceCard = document.createElement('div');
                        serviceCard.className = 'item-card';
                        serviceCard.dataset.serviceId = service.id;
                        serviceCard.dataset.serviceName = `${service.name} (${service.price} FCFA)`;
                        serviceCard.innerHTML = `
                            <img src="/public/assets/images/${service.image_url ?? 'default-service.jpg'}" alt="${service.name}">
                            <div class="item-card-title">${service.name} (${service.price} FCFA)</div>`;
                        modalList.appendChild(serviceCard); // CORRECTION : On ajoute la carte à la modale
                    });
                    addServiceListeners();
                });
        });
    });

    // Étape 2: Clic sur une prestation
    function addServiceListeners() {
        // NOUVEAU : On écoute les clics dans la modale
        modalList.querySelectorAll('.item-card').forEach(card => {
            card.addEventListener('click', () => {
                // Pas besoin de highlight dans la modale, on ferme directement
                const serviceId = card.dataset.serviceId;
                selection.serviceName = card.dataset.serviceName;
                finalInputs.service.value = serviceId;
                recaps.service.textContent = selection.serviceName;

                // NOUVEAU : On affiche la sélection de la prestation sur la page principale
                activateColumn(cols.services);
                const servicePhotoUrl = card.querySelector('img')?.src || '/public/assets/images/default-service.jpg';
                lists.services.innerHTML = `<div class="item-card is-selected"><img src="${servicePhotoUrl}" alt="${selection.serviceName}"><div class="item-card-title">${selection.serviceName}</div></div>`;

                // NOUVEAU : On reste dans la modale pour afficher les barbiers
                modalTitle.textContent = 'Choisissez votre spécialiste';
                modalList.innerHTML = '<div class="placeholder">Chargement...</div>';
                modalBackBtn.style.display = 'inline-block'; // On affiche le bouton retour
                modalBackBtn.dataset.previousStep = 'services'; // On stocke l'étape précédente

                // NOUVEAU : Si un barbier est déjà choisi, on passe directement à la fin. Sinon, on les charge.
                if (selection.barberId) { handleBarberSelection(card); }
                else { fetchBarbers(serviceId); }
            });
        });
    }

    // Étape 3: Clic sur un spécialiste
    function addBarberListeners() {
        // NOUVEAU : On écoute les clics sur les barbiers dans la modale
        modalList.querySelectorAll('.item-card').forEach(card => card.addEventListener('click', () => handleBarberSelection(card)));
    }

    // NOUVEAU : Fonction centralisée pour gérer la sélection d'un barbier
    function handleBarberSelection(barberCard) {
        // Si la carte vient de la liste des barbiers, on récupère les infos.
        // Si elle vient de la liste des services (quand un barbier est pré-sélectionné), on ne fait rien ici.
        if (barberCard.dataset.barberId) {
            selection.barberId = barberCard.dataset.barberId;
            selection.barberName = barberCard.dataset.barberName;
            finalInputs.barber.value = selection.barberId;
            recaps.barber.textContent = selection.barberName;
        }

        // Fermer la modale
        modal.classList.add('is-hidden');
        document.body.style.overflow = '';

        // Afficher la colonne finale sur la page principale
        if (window.innerWidth <= 1024) {
            resetColumn(cols.categories);
            showBackButton('col-categories'); // Permet de revenir au tout début
        }
        
        // On active la colonne des barbiers sur la page principale pour montrer la sélection
        if (selection.barberId) { // On s'assure qu'un barbier est bien sélectionné
            activateColumn(cols.barbers);
            const barberPhotoUrl = document.querySelector(`#quick-barber-choice-v2 .barber-card img[alt="${selection.barberName}"]`)?.src || '/public/assets/images/default-barber.jpg';
            lists.barbers.innerHTML = `<div class="item-card is-selected"><img src="${barberPhotoUrl}" alt="${selection.barberName}"><div class="item-card-title">${selection.barberName}</div></div>`;
        }

        activateColumn(cols.final);

        // NOUVEAU : On fait défiler la vue jusqu'au formulaire final pour que l'utilisateur sache quoi faire.
        cols.final.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function fetchBarbers(serviceId) {
        fetch(`/src/get_barbers.php?service_id=${serviceId}`)
            .then(response => response.json())
            .then(barbers => {
                modalList.innerHTML = '';
                barbers.forEach(barber => {
                    const btn = document.createElement('div');
                    btn.className = 'item-card';
                    btn.dataset.barberId = barber.id;
                    btn.dataset.barberName = barber.name;
                    btn.innerHTML = `
                        <img src="/public/assets/images/${barber.photo_url ?? 'default-barber.jpg'}" alt="${barber.name}">
                        <div class="item-card-title">${barber.name}</div>
                    `;
                    modalList.appendChild(btn);
                });
                addBarberListeners();
            });
    }

    // CORRECTION : Gestion du clic sur les cartes de barbier en haut de la page
    document.querySelectorAll('#quick-barber-choice-v2 .choose-button').forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault();
            const barberId = button.dataset.barberId;
            const barberName = button.dataset.barberName;
            const barberPhoto = button.closest('.barber-card').querySelector('img').src;

            // Mettre à jour la sélection
            selection.barberId = barberId;
            selection.barberName = barberName;
            finalInputs.barber.value = barberId;
            recaps.barber.textContent = barberName;
            
            // Activer et pré-remplir la colonne des spécialistes avec la carte
            activateColumn(cols.barbers);
            lists.barbers.innerHTML = `<div class="item-card is-selected"><img src="${barberPhoto}" alt="${barberName}"><div class="item-card-title">${barberName}</div></div>`;
            
            // On rend la colonne non-cliquable pour éviter un changement
            cols.barbers.style.pointerEvents = 'none';

            // Faire défiler vers le conteneur de réservation
            container.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    // NOUVEAU : Fonction pour filtrer les catégories affichées en fonction du barbier sélectionné
    function filterCategoriesForBarber(barberId) {
        fetch(`/src/get_categories_for_barber.php?barber_id=${barberId}`)
            .then(response => response.json())
            .then(allowedCategoryIds => {
                const allCategoryCards = cols.categories.querySelectorAll('.item-card');
                let hasVisibleCategories = false;
                allCategoryCards.forEach(card => {
                    const categoryId = parseInt(card.dataset.categoryId, 10);
                    if (allowedCategoryIds.includes(categoryId)) {
                        card.style.display = 'block';
                        hasVisibleCategories = true;
                    } else {
                        card.style.display = 'none';
                    }
                });
                // Afficher un message si aucune catégorie n'est compatible
                // (Ce cas ne devrait pas arriver si la DB est bien configurée)
            });
    }


    // Si un barbier est présélectionné via l'URL, on simule un clic
    const preselectedBarberId = new URLSearchParams(window.location.search).get('barber_id');
    if (preselectedBarberId) {
        document.querySelector(`.choose-button[data-barber-id="${preselectedBarberId}"]`)?.click();
    }

    // NOUVEAU : Gestion de la fermeture de la modale
    if (modal) {
        modalCloseBtn.addEventListener('click', () => {
            modal.classList.add('is-hidden');
            document.body.style.overflow = '';
        });
        modal.addEventListener('click', (e) => {
            if (e.target === modal) { // Si on clique sur le fond de l'overlay
                modal.classList.add('is-hidden');
                document.body.style.overflow = '';
            }
        });
        modalBackBtn.addEventListener('click', () => {
            // Pour l'instant, le seul retour possible est vers les services
            if (modalBackBtn.dataset.previousStep === 'services') {
                // On simule un clic sur la catégorie déjà sélectionnée pour recharger les services
                const selectedCategory = cols.categories.querySelector('.item-card.is-selected');
                if (selectedCategory) selectedCategory.click();
            }
        });
    }

    // NOUVEAU : Permettre de modifier un choix en cliquant sur la colonne
    function addRechoiceListeners() {
        cols.services.addEventListener('click', () => {
            const selectedCategory = cols.categories.querySelector('.item-card.is-selected');
            if (selectedCategory) selectedCategory.click();
        });
        cols.barbers.addEventListener('click', () => {
            const selectedService = finalInputs.service.value;
            // N'ouvre la modale que si un barbier n'a pas été présélectionné
            if (selectedService && !selection.barberId) {
                modal.classList.remove('is-hidden');
                document.body.style.overflow = 'hidden';
                fetchBarbers(selectedService);
            }
        });
    }

    // NOUVEAU : Gestion du bouton retour
    const backButton = document.getElementById('v2-back-button');
    if (backButton) {
        backButton.addEventListener('click', () => {
            const targetColId = backButton.dataset.targetCol;
            if (!targetColId) return;

            // Cacher toutes les colonnes
            Object.values(cols).forEach(col => resetColumn(col));

            // Afficher la colonne cible
            activateColumn(document.getElementById(targetColId));

            // Mettre à jour la cible du bouton retour
            if (targetColId === 'col-services') {
                showBackButton('col-categories');
            } else if (targetColId === 'col-barbers') {
                showBackButton('col-services');
            } else {
                showBackButton(null); // Cacher le bouton si on est à la première étape
            }
        });
    }

    // NOUVEAU : Logique de la barre de recherche
    function initSearch() {
        // 1. Récupérer toutes les données (catégories + services)
        fetch('/src/search_all.php')
            .then(response => response.json())
            .then(data => {
                allSearchableItems = data;
            });

        // 2. Écouter la saisie dans l'input
        searchInput.addEventListener('input', () => {
            const query = searchInput.value.toLowerCase().trim();
            if (query.length < 2) {
                searchResultsContainer.classList.add('is-hidden');
                return;
            }

            const results = allSearchableItems.filter(item => 
                item.name.toLowerCase().includes(query)
            );

            displaySearchResults(results);
        });

        // Cacher les résultats si on clique ailleurs
        document.addEventListener('click', (e) => {
            if (!searchResultsContainer.contains(e.target) && e.target !== searchInput) {
                searchResultsContainer.classList.add('is-hidden');
            }
        });
    }

    function displaySearchResults(results) {
        searchResultsContainer.innerHTML = '';
        if (results.length === 0) {
            searchResultsContainer.innerHTML = '<div class="search-result-item"><span>Aucun résultat</span></div>';
        } else {
            results.slice(0, 10).forEach(item => { // On limite à 10 résultats
                const div = document.createElement('div');
                div.className = 'search-result-item';
                div.innerHTML = `${item.name} <span>${item.type === 'category' ? 'Catégorie' : 'Prestation'}</span>`;
                div.addEventListener('click', () => {
                    handleSearchResultClick(item);
                });
                searchResultsContainer.appendChild(div);
            });
        }
        searchResultsContainer.classList.remove('is-hidden');
    }

    function handleSearchResultClick(item) {
        searchInput.value = '';
        searchResultsContainer.classList.add('is-hidden');

        if (item.type === 'category') {
            // Simuler un clic sur la carte de catégorie correspondante
            document.querySelector(`.item-card[data-category-id="${item.id}"]`)?.click();
        } else if (item.type === 'service') {
            // 1. Simuler un clic sur la catégorie parente pour ouvrir la modale
            const categoryCard = document.querySelector(`.item-card[data-category-id="${item.category_id}"]`);
            if (categoryCard) categoryCard.click();
            // 2. Simuler un clic sur le service dans la modale (après un court délai pour le chargement)
            setTimeout(() => {
                modal.querySelector(`.item-card[data-service-id="${item.id}"]`)?.click();
            }, 500);
        }
    }

    // Initialisation de Flatpickr
    flatpickr("#datetime-picker", {
        enableTime: true,
        dateFormat: "Y-m-d H:i",
        minDate: "today",
        time_24hr: true,
        minuteIncrement: 15,
        locale: "fr"
    });

    addRechoiceListeners();
    initSearch(); // On initialise la recherche

    // Gestion de la soumission du formulaire (identique à l'ancien)
    const form = document.getElementById('reservation-v2-form');
    if (form) {
        form.addEventListener('submit', function(event) {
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
                    const clientName = formData.get('client_name');
                    const reservationTime = formData.get('reservation_time');
                    const serviceName = recaps.service.textContent.split(' (')[0];
                    const barberName = recaps.barber.textContent;

                    let message = `Bonjour, je suis ${clientName}.\n\n`;
                    message += `Je viens de confirmer ma réservation pour le *${reservationTime}*.\n\n`;
                    message += `*Récapitulatif :*\n`;
                    message += `- Prestation : ${serviceName}\n`;
                    message += `- Spécialiste : ${barberName}\n\n`;
                    message += `Merci !`;

                    const encodedMessage = encodeURIComponent(message);
                    const whatsappNumber = "22890290081"; // Votre numéro WhatsApp
                    const whatsappUrl = `https://wa.me/${whatsappNumber}?text=${encodedMessage}`;

                    window.location.href = whatsappUrl;
                } else {
                    alert('Erreur : ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Une erreur technique est survenue.');
            })
            .finally(() => {
                submitButton.disabled = false;
                submitButton.textContent = 'Confirmer et envoyer sur WhatsApp';
            });
        });
    }
});