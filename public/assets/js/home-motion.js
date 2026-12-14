if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.add('home-arrived');
            observer.unobserve(entry.target);
        }
    });
    document.querySelectorAll('.home-section, .home-service').forEach(section => observer.observe(section));
}
