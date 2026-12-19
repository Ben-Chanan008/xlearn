// Fades [data-reveal] elements in as they scroll into view; anything already on screen is left alone
export function initReveal() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const elements = [...document.querySelectorAll('[data-reveal]')]
        .filter((el) => el.getBoundingClientRect().top > window.innerHeight);

    if (!elements.length) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.remove('reveal-hidden');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.15 });

    elements.forEach((el) => {
        el.classList.add('reveal-hidden');
        observer.observe(el);
    });
}
