import '@fontsource/newsreader/500.css';
import '@fontsource/newsreader/600.css';
import '@fontsource/newsreader/700.css';
import '@fontsource/ibm-plex-sans/400.css';
import '@fontsource/ibm-plex-sans/500.css';
import '@fontsource/ibm-plex-sans/600.css';
import '@fontsource/ibm-plex-sans/700.css';
import '@fontsource/ibm-plex-mono/400.css';
import '@fontsource/ibm-plex-mono/400-italic.css';
import '@fontsource/ibm-plex-mono/500.css';
import '@fontsource/ibm-plex-mono/600.css';
import '@fontsource/ibm-plex-mono/700.css';
import '@fontsource/ibm-plex-mono/700-italic.css';

import Alpine from 'alpinejs';

// U3 — Count-up KPI & hero (mendarat TEPAT pada nilai asli, hormati prefers-reduced-motion)
Alpine.data('hakkuCountUp', (target, format = 'int', prefix = '', suffix = '') => ({
    display: '',
    formatNumber(val) {
        const num = Math.round(Number(val) || 0);
        if (format === 'rupiah') {
            return 'Rp' + num.toLocaleString('id-ID');
        }
        return prefix + num.toLocaleString('id-ID') + suffix;
    },
    init() {
        const finalTarget = Number(target) || 0;
        const finalFormatted = this.formatNumber(finalTarget);
        const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reduceMotion || finalTarget <= 0) {
            this.display = finalFormatted;
            return;
        }

        const duration = 600;
        const start = performance.now();
        const easeOutExpo = (t) => (t === 1 ? 1 : 1 - Math.pow(2, -10 * t));

        const step = (now) => {
            const elapsed = now - start;
            const progress = Math.min(1, Math.max(0, elapsed / duration));
            if (progress >= 1) {
                this.display = finalFormatted;
                return;
            }
            this.display = this.formatNumber(finalTarget * easeOutExpo(progress));
            requestAnimationFrame(step);
        };

        this.display = this.formatNumber(0);
        requestAnimationFrame(step);
    },
}));

// U9 — Skeleton proses agen dengan teks status jujur (tanpa persentase palsu)
Alpine.data('hakkuDraftProgress', () => ({
    isDrafting: false,
    stepIdx: 0,
    steps: [
        'Menyusun surat…',
        'Memeriksa kutipan…',
        'Mencocokkan rujukan bukti…',
    ],
    timer: null,
    get currentLabel() {
        return this.steps[this.stepIdx % this.steps.length];
    },
    start() {
        if (this.isDrafting) return;
        this.isDrafting = true;
        this.stepIdx = 0;
        this.timer = setInterval(() => {
            this.stepIdx = (this.stepIdx + 1) % this.steps.length;
        }, 1800);
    },
    destroy() {
        if (this.timer) {
            clearInterval(this.timer);
            this.timer = null;
        }
    },
}));

// Pointer spotlight halus pada kartu (khusus pointer presisi / desktop)
Alpine.data('hakkuSpotlight', () => ({
    onMove(event) {
        if (!window.matchMedia || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
        const rect = this.$el.getBoundingClientRect();
        this.$el.style.setProperty('--mx', `${Math.round(event.clientX - rect.left)}px`);
        this.$el.style.setProperty('--my', `${Math.round(event.clientY - rect.top)}px`);
    },
}));

window.Alpine = Alpine;

Alpine.start();

// Progressive scroll-reveal fallback untuk browser tanpa CSS view() timeline
(() => {
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || !('IntersectionObserver' in window)) return;

    const nodes = document.querySelectorAll('.hakku-scroll-reveal');
    if (nodes.length === 0) return;

    const observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    entry.target.classList.remove('is-waiting');
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            }
        },
        { threshold: 0.12, rootMargin: '0px 0px -32px 0px' }
    );

    nodes.forEach((node) => {
        const rect = node.getBoundingClientRect();
        if (rect.top > window.innerHeight * 0.92) {
            node.classList.add('is-waiting');
            observer.observe(node);
        }
    });
})();

// Scroll-progress fallback bila CSS animation-timeline: scroll() belum didukung
(() => {
    const bar = document.querySelector('.hakku-scroll-progress');
    if (!bar) return;
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) return;
    if (window.CSS && CSS.supports && CSS.supports('(animation-timeline: scroll()) and (animation-range: 0% 100%)')) return;

    let ticking = false;
    const update = () => {
        const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        const pct = Math.min(1, Math.max(0, window.scrollY / max));
        bar.style.transform = `scaleX(${pct})`;
        ticking = false;
    };
    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    }, { passive: true });
    update();
})();
