(() => {
    const hero = document.querySelector('[data-hero-carousel]');
    if (!hero) return;

    const slides = [...hero.querySelectorAll('[data-hero-slide]')];
    if (slides.length < 2) return;

    const dots = [...hero.querySelectorAll('[data-hero-dot]')];
    const prevBtn = hero.querySelector('[data-hero-prev]');
    const nextBtn = hero.querySelector('[data-hero-next]');
    const caption = hero.querySelector('[data-hero-caption]');
    const link = hero.querySelector('[data-hero-link]');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const INTERVAL_MS = 5500;

    let current = 0;
    let timer = null;

    function show(index) {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            slide.classList.toggle('is-active', i === current);
        });
        dots.forEach((dot, i) => {
            const active = i === current;
            dot.classList.toggle('is-active', active);
            dot.setAttribute('aria-current', active ? 'true' : 'false');
        });
        const activeSlide = slides[current];
        if (caption && activeSlide) {
            caption.textContent = `${activeSlide.dataset.title} · ${activeSlide.dataset.location}`;
        }
        if (link && activeSlide?.dataset.url) {
            link.setAttribute('href', activeSlide.dataset.url);
        }
    }

    function stop() {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
    }

    function start() {
        if (reduceMotion) return;
        stop();
        timer = setInterval(() => {
            if (!document.hidden) show(current + 1);
        }, INTERVAL_MS);
    }

    prevBtn?.addEventListener('click', () => {
        show(current - 1);
        start();
    });
    nextBtn?.addEventListener('click', () => {
        show(current + 1);
        start();
    });
    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
            show(i);
            start();
        });
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) stop();
        else start();
    });

    start();
})();
