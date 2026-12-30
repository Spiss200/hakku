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

window.Alpine = Alpine;

Alpine.start();
