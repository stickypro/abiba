// public/presentation.js
document.addEventListener('DOMContentLoaded', () => {
    const wrapper = document.querySelector('.presentation-wrapper');
    const slides = document.querySelectorAll('.presentation-slide');
    const dotsContainer = document.querySelector('.presentation-dots');
    if (!wrapper || slides.length === 0) return;

    let currentSlide = 0;
    const slideInterval = 7000; // 7 secondes par slide
    let autoSlideTimer;

    // Créer les points de navigation
    slides.forEach((_, index) => {
        const dot = document.createElement('div');
        dot.classList.add('dot-indicator');
        if (index === 0) dot.classList.add('is-active');
        dot.addEventListener('click', () => {
            goToSlide(index);
            resetTimer();
        });
        dotsContainer.appendChild(dot);
    });
    const dots = document.querySelectorAll('.dot-indicator');

    function runTextSplit(slide) {
        const title = slide.querySelector('[data-text-split]');
        if (title && !title.classList.contains('is-split')) {
            const text = title.textContent;
            title.innerHTML = '';
            text.split('').forEach((char, index) => {
                const span = document.createElement('span');
                span.className = 'char';
                span.textContent = char === ' ' ? '\u00A0' : char; // Gérer les espaces
                span.style.transitionDelay = `${index * 0.04}s`;
                title.appendChild(span);
            });
            title.classList.add('is-split');
        }
    }

    function goToSlide(slideIndex) {
        // Mettre à jour la classe active sur les slides
        slides.forEach(slide => slide.classList.remove('is-active'));
        const newActiveSlide = slides[slideIndex];
        newActiveSlide.classList.add('is-active');

        // NOUVEAU : Lancer l'animation de texte
        runTextSplit(newActiveSlide);

        // NOUVEAU : Appliquer un délai en cascade pour les listes
        newActiveSlide.querySelectorAll('.ranking-item, .appointment-row').forEach((item, index) => {
            item.style.setProperty('--i', index);
        });

        // Mettre à jour le point actif
        dots.forEach(dot => dot.classList.remove('is-active'));
        dots[slideIndex].classList.add('is-active');

        currentSlide = slideIndex;
    }

    function nextSlide() {
        const nextIndex = (currentSlide + 1) % slides.length;
        goToSlide(nextIndex);
    }

    function startTimer() {
        autoSlideTimer = setInterval(nextSlide, slideInterval);
    }

    function resetTimer() {
        clearInterval(autoSlideTimer);
        startTimer();
    }

    // Initialiser la première slide
    goToSlide(0);

    // Démarrer le défilement automatique
    startTimer();

    // Cacher le footer et le header sur cette page spécifique
    document.querySelector('.header-container')?.style.setProperty('display', 'none', 'important');
    document.querySelector('.site-footer')?.style.setProperty('display', 'none', 'important');
});