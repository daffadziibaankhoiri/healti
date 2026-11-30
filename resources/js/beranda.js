// Animasi landing page (hanya dimuat di beranda). Dilewati bila pengguna memilih reduced motion.
// Sengaja hanya dua gerakan: teks hero masuk berurutan untuk mengarahkan mata ke judul dan tombol,
// lalu fitur inti muncul saat digulir. Foto hero tidak dianimasikan supaya langsung tampil (LCP).
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
    gsap.from('.landing-hero-copy > *', { y: 24, autoAlpha: 0, stagger: 0.1, duration: 0.6, ease: 'power3.out' });

    // Kartu disembunyikan dulu agar tidak berkedip sebelum masuk viewport.
    gsap.set('.landing-feature', { y: 32, autoAlpha: 0 });
    ScrollTrigger.batch('.landing-feature', {
        start: 'top 85%',
        once: true,
        onEnter: (kartu) => gsap.to(kartu, { y: 0, autoAlpha: 1, stagger: 0.12, duration: 0.6, ease: 'power2.out' }),
    });
});
