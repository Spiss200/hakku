{{-- Panel provenans kutipan hukum H20.3: dibuka saat chip [R..] atau baris aturan diklik.
     Murni escaped (x-text), tanpa output raw unescaped, sorotan <mark> kuningan lembut AA+, 3 tautan resmi tab baru. --}}
<div
    x-data="{
        open: false,
        copied: false,
        rule: null,
        parts() {
            const text = (this.rule && this.rule.text) ? String(this.rule.text) : '';
            const phrase = (this.rule && this.rule.highlight_phrase) ? String(this.rule.highlight_phrase).trim() : '';
            if (!phrase) return { before: text, match: '', after: '' };
            const idx = text.toLowerCase().indexOf(phrase.toLowerCase());
            if (idx === -1) return { before: text, match: '', after: '' };
            return {
                before: text.slice(0, idx),
                match: text.slice(idx, idx + phrase.length),
                after: text.slice(idx + phrase.length),
            };
        },
        openPanel(detail) {
            if (!detail) return;
            this.rule = detail;
            this.copied = false;
            this.open = true;
            this.$nextTick(() => { this.$refs.closeBtn?.focus(); });
        },
        closePanel() {
            this.open = false;
            this.copied = false;
        },
        copyQuote() {
            if (!this.rule) return;
            const header = [this.rule.regulation, this.rule.article].filter(Boolean).join(' ');
            const payload = (header ? header + ' — ' : '') + (this.rule.text || '');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(payload).then(() => {
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 2200);
                }).catch(() => {});
            }
        },
        ariaFor(src) {
            const reg = (this.rule && (this.rule.ref || ((this.rule.regulation || '') + ' ' + (this.rule.article || '')).trim())) || 'aturan hukum';
            const inst = (src && src.institution) ? src.institution : 'sumber resmi';
            return 'Buka ' + reg + ' di ' + inst + ' (tab baru)';
        }
    }"
    @open-source-panel.window="openPanel($event.detail)"
    @keydown.escape.window="if (open) closePanel()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-end"
    role="dialog"
    aria-modal="true"
    aria-labelledby="source-panel-title"
>
    <div
        x-show="open"
        x-transition.opacity.duration.180ms
        @click="closePanel()"
        class="fixed inset-0 bg-deep/60"
        aria-hidden="true"
    ></div>

    <aside
        x-show="open"
        x-transition:enter="transition ease-hakku-entrance duration-240"
        x-transition:enter-start="translate-y-6 sm:translate-y-0 sm:translate-x-8 opacity-0"
        x-transition:enter-end="translate-y-0 sm:translate-x-0 opacity-100"
        x-transition:leave="transition ease-hakku-exit duration-180"
        x-transition:leave-start="translate-y-0 sm:translate-x-0 opacity-100"
        x-transition:leave-end="translate-y-6 sm:translate-y-0 sm:translate-x-8 opacity-0"
        class="relative z-10 w-full sm:max-w-lg max-h-[88vh] sm:h-full sm:max-h-screen bg-card border-t sm:border-t-0 sm:border-l border-line rounded-t-2xl sm:rounded-none shadow-lift flex flex-col overflow-hidden"
    >
        <header class="px-5 py-4 bg-card2 border-b border-line flex items-start justify-between gap-3">
            <div class="space-y-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-ink-blue/10 text-ink-blue border border-ink-blue/25"
                        x-text="rule?.id || 'R'"
                    ></span>
                    <span
                        class="text-[11px] font-semibold px-2.5 py-0.5 rounded-pill border"
                        :class="rule?.is_verbatim ? 'bg-emerald/10 text-emerald border-emerald/30' : 'bg-amber/15 text-amber border-amber/30'"
                        x-text="rule?.is_verbatim ? 'Kutipan resmi' : 'Ringkasan internal'"
                    ></span>
                </div>
                <h2 id="source-panel-title" class="font-display text-lg font-semibold text-ink leading-snug break-words" x-text="rule?.ref || ((rule?.regulation || '') + ' ' + (rule?.article || ''))"></h2>
                <p class="text-[11px] font-mono text-ink3">
                    <span x-text="rule?.regulation || '-'"></span>
                    <template x-if="rule?.accessed_at">
                        <span> · diakses <span x-text="rule.accessed_at"></span></span>
                    </template>
                </p>
            </div>
            <button
                ref="closeBtn"
                type="button"
                @click="closePanel()"
                aria-label="Tutup panel sumber aturan"
                class="min-w-[44px] min-h-[44px] rounded-xl border border-line bg-card text-ink2 hover:bg-paper2 flex items-center justify-center shrink-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brass"
            >
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </header>

        <div class="p-5 overflow-y-auto space-y-5 flex-1">
            {{-- Teks aturan dengan sorotan <mark> kuningan lembut (kontras AA+) --}}
            <div class="space-y-2">
                <p class="text-label uppercase text-ink3" x-text="rule?.article ? 'Nomor pasal: ' + rule.article : 'Bunyi aturan'"></p>
                <blockquote class="p-4 rounded-xl bg-card2 border border-line text-sm leading-[1.75] text-ink font-mono tabular-nums break-words">
                    <span x-text="parts().before"></span><mark x-show="parts().match" class="hakku-mark" x-text="parts().match"></mark><span x-text="parts().after"></span>
                </blockquote>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <button
                        type="button"
                        @click="copyQuote()"
                        class="min-h-[44px] sm:min-h-[38px] inline-flex items-center gap-2 px-3.5 rounded-ctrl border border-line bg-card text-xs font-semibold text-ink hover:bg-paper2 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-brass"
                    >
                        <svg class="w-4 h-4 text-brass" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                        <span x-text="copied ? 'Kutipan tersalin' : 'Salin kutipan'">Salin kutipan</span>
                    </button>
                    <p class="text-[11px] text-ink3">Bila tautan tidak menyorot, cari nomor pasal ini di dokumen sumber.</p>
                </div>
            </div>

            {{-- Catatan selisih antar sumber --}}
            <template x-if="rule?.source_discrepancy">
                <div class="p-3.5 rounded-xl bg-paper2/70 border border-line2 text-xs text-ink2 space-y-1">
                    <p class="font-semibold text-ink">Catatan pemeriksaan 3 sumber</p>
                    <p x-text="rule.source_discrepancy"></p>
                </div>
            </template>

            {{-- Daftar 3 tautan sumber resmi --}}
            <div class="space-y-2.5">
                <p class="text-label uppercase text-ink3">Tiga sumber resmi</p>
                <ul class="space-y-2">
                    <template x-for="(src, idx) in (rule?.sources || [])" :key="idx">
                        <li>
                            <a
                                :href="src.deep_link || src.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                :aria-label="ariaFor(src)"
                                class="min-h-[44px] px-3.5 py-2.5 rounded-xl border border-line bg-card2 hover:bg-paper2 hover:border-brass/50 flex items-center justify-between gap-3 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-brass"
                            >
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink truncate" x-text="src.institution || 'Sumber resmi'"></p>
                                    <p class="text-[11px] font-mono text-ink3">
                                        <span x-text="src.role_label || 'Sumber'"></span>
                                        <span> · </span>
                                        <span x-text="(src.doc_type || 'pdf').toUpperCase()"></span>
                                        <template x-if="src.page_hint">
                                            <span x-text="' hlm. ' + src.page_hint"></span>
                                        </template>
                                        <template x-if="src.link_verified === false">
                                            <span class="text-amber"> · belum dicek visual</span>
                                        </template>
                                    </p>
                                </div>
                                <svg class="w-4 h-4 text-brass shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><path d="M15 3h6v6"/><path d="M10 14L21 3"/>
                                </svg>
                            </a>
                        </li>
                    </template>
                </ul>
                <p class="text-[11px] text-ink3">
                    Catatan: tautan PDF hanya membuka nomor halaman (<span class="font-mono">#page</span>), tidak menyorot teks di dalam PDF. Semua tautan membuka tab baru.
                </p>
            </div>
        </div>
    </aside>
</div>
