// Animasi landing page (hanya dimuat di beranda). Dilewati bila pengguna memilih reduced motion.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
    gsap.timeline({ defaults: { duration: 0.7, ease: 'power3.out' } })
        .from('.landing-topbar', { y: -24, autoAlpha: 0, duration: 0.5 })
        .from('.landing-hero-copy > *', { y: 32, autoAlpha: 0, stagger: 0.12 }, '-=0.2')
        .from('.landing-photo', { scale: 0.92, autoAlpha: 0, duration: 0.9 }, '<0.1')
        .from('.landing-trust li', { y: 12, autoAlpha: 0, stagger: 0.08, duration: 0.4 }, '-=0.4');

    gsap.from('.landing-features-section > h2, .landing-features-sub', {
        y: 24,
        autoAlpha: 0,
        stagger: 0.1,
        duration: 0.6,
        ease: 'power2.out',
        scrollTrigger: { trigger: '.landing-features-section', start: 'top 80%' },
    });

    // Kartu disembunyikan dulu agar tidak berkedip sebelum batch-nya masuk viewport.
    gsap.set('.landing-feature', { y: 40, autoAlpha: 0 });
    ScrollTrigger.batch('.landing-feature', {
        start: 'top 85%',
        once: true,
        onEnter: (kartu) => gsap.to(kartu, { y: 0, autoAlpha: 1, stagger: 0.1, duration: 0.6, ease: 'power2.out' }),
    });

    gsap.from('.landing-cta', {
        y: 40,
        autoAlpha: 0,
        duration: 0.7,
        ease: 'power2.out',
        scrollTrigger: { trigger: '.landing-cta', start: 'top 85%' },
    });
});
