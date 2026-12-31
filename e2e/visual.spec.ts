import { expect, test, type Page } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { resolve } from 'node:path';

const SCREENSHOT_DIR = resolve('docs/screenshots');
mkdirSync(SCREENSHOT_DIR, { recursive: true });

const WIDTHS = [
    { name: '320', width: 320, height: 740 },
    { name: '360', width: 360, height: 780 },
    { name: '390', width: 390, height: 844 },
    { name: '768', width: 768, height: 1024 },
    { name: '1280', width: 1280, height: 800 },
    { name: '390x640', width: 390, height: 640 },
];

const DEMO_EMAIL = 'demo@hakku.test';
const DEMO_PASSWORD = 'password';

async function loginDemo(page: Page) {
    await page.goto('/login');
    await page.fill('#email', DEMO_EMAIL);
    await page.fill('#password', DEMO_PASSWORD);
    await Promise.all([
        page.waitForURL('**/dashboard'),
        page.click('button[type="submit"]'),
    ]);
}

async function auditPage(page: Page, pageKey: string, viewportName: string, width: number) {
    const result = await page.evaluate((vw) => {
        const issues: string[] = [];

        // 1) Horizontal overflow check
        if (document.documentElement.scrollWidth > window.innerWidth + 1) {
            issues.push(
                `Overflow horizontal: scrollWidth=${document.documentElement.scrollWidth} > innerWidth=${window.innerWidth}`
            );
        }

        // Helpers
        const isVisible = (el: Element): boolean => {
            const closedDetails = el.closest('details:not([open])');
            if (closedDetails && !el.closest('summary')) return false;
            const style = window.getComputedStyle(el);
            if (style.display === 'none' || style.visibility === 'hidden' || Number(style.opacity) === 0) return false;
            const rect = el.getBoundingClientRect();
            return rect.width > 0 && rect.height > 0;
        };

        const parseRgba = (color: string): [number, number, number, number] | null => {
            const m = color.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?\)/);
            if (!m) return null;
            return [Number(m[1]), Number(m[2]), Number(m[3]), m[4] === undefined ? 1 : Number(m[4])];
        };

        const luminance = (r: number, g: number, b: number): number => {
            const srgb = [r, g, b].map((v) => {
                const c = v / 255;
                return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
            });
            return 0.2126 * srgb[0] + 0.7152 * srgb[1] + 0.0722 * srgb[2];
        };

        const contrastRatio = (c1: [number, number, number], c2: [number, number, number]): number => {
            const l1 = luminance(...c1);
            const l2 = luminance(...c2);
            return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
        };

        // 2) Truncated ellipsis on status / stage / deadline labels
        const statusCandidates = Array.from(document.querySelectorAll('span, p, div')).filter((el) => {
            if (!isVisible(el)) return false;
            const text = (el.textContent ?? '').trim();
            if (text.length === 0 || text.length > 60) return false;
            return /^(Status berkas|Jalur eskalasi|Lewat \d+|Sisa \d+|Sudah dicek|Belum bisa dikirim)/.test(text);
        });
        for (const el of statusCandidates) {
            const style = window.getComputedStyle(el);
            if (style.textOverflow === 'ellipsis' && el.scrollWidth > el.clientWidth + 1) {
                issues.push(`Label terpotong elipsis: "${(el.textContent ?? '').trim()}"`);
            }
        }

        // 3) Touch target >= 44px on width <= 390 (excluding inline text links inside paragraphs)
        if (vw <= 390) {
            const interactives = Array.from(document.querySelectorAll('a, button, input[type="submit"]')).filter((el) => {
                if (!isVisible(el)) return false;
                if (el.closest('p') && el.tagName === 'A') return false;
                // WCAG 2.5.8 inline exception: citation chips inside typed letter prose use expanded ::before hit area
                if (el.hasAttribute('data-inline-citation')) return false;
                if (el.classList.contains('after:content-[\'\']')) return false; // stretched card link
                const cls = el.className?.toString() ?? '';
                if (cls.includes('sr-only')) return false;
                // Exclude inline text link inside small secondary copy or checkbox wrapper
                const rect = el.getBoundingClientRect();
                if (rect.width < 1 || rect.height < 1) return false;
                // Only check primary/clickable controls inside viewport (not hidden overflow)
                return rect.right > 0 && rect.left < vw;
            });

            const rects: Array<{ el: Element; label: string; rect: DOMRect }> = [];
            for (const el of interactives) {
                const rect = el.getBoundingClientRect();
                const label = (el.getAttribute('aria-label') || el.textContent || el.tagName).trim().slice(0, 40);
                // Inline anchor stretched to card title is allowed; check height on button/control
                if (rect.height < 43.5 && !el.querySelector('h3')) {
                    issues.push(`Target sentuh < 44px: "${label}" (${Math.round(rect.width)}x${Math.round(rect.height)}px)`);
                }
                rects.push({ el, label, rect });
            }

            // 4) Overlapping interactive elements check (sibling/distinct controls, ignoring parent/child)
            for (let i = 0; i < rects.length; i++) {
                for (let j = i + 1; j < rects.length; j++) {
                    const a = rects[i];
                    const b = rects[j];
                    if (a.el.contains(b.el) || b.el.contains(a.el)) continue;
                    // Ignore sticky/fixed bars layered above scrollable content
                    const posA = window.getComputedStyle(a.el.closest('header, [class*="fixed"], [class*="sticky"]') || a.el).position;
                    const posB = window.getComputedStyle(b.el.closest('header, [class*="fixed"], [class*="sticky"]') || b.el).position;
                    if (posA === 'fixed' || posB === 'fixed' || posA === 'sticky' || posB === 'sticky') continue;

                    const overlapX = Math.max(0, Math.min(a.rect.right, b.rect.right) - Math.max(a.rect.left, b.rect.left));
                    const overlapY = Math.max(0, Math.min(a.rect.bottom, b.rect.bottom) - Math.max(a.rect.top, b.rect.top));
                    if (overlapX > 6 && overlapY > 6) {
                        issues.push(`Elemen interaktif tumpang tindih: "${a.label}" vs "${b.label}" (${Math.round(overlapX)}x${Math.round(overlapY)}px)`);
                    }
                }
            }
        }

        // 5) Contrast AA on actual dark ink surfaces (.surface-l3, dark ink sidebar <aside>)
        const inkPanels = Array.from(document.querySelectorAll('.surface-l3, aside[class*="from-deep"], aside[class*="bg-deep"]'));
        for (const panel of inkPanels) {
            if (!isVisible(panel)) continue;
            const bg: [number, number, number] = [12, 33, 41]; // #0C2129 deep ink base
            const texts = Array.from(panel.querySelectorAll('p, span, h1, h2, h3, a, li')).filter((el) => {
                if (!isVisible(el)) return false;
                if (el.children.length > 0) return false;
                if (el.closest('.brass-seal')) return false; // gold radial-gradient seal bg, not dark ink
                if (el.getAttribute('aria-hidden') === 'true' || el.classList.contains('editorial-watermark')) return false; // decorative watermark
                const txt = (el.textContent ?? '').trim();
                return txt.length > 0;
            });
            for (const el of texts) {
                const style = window.getComputedStyle(el);
                const parsed = parseRgba(style.color);
                if (!parsed) continue;
                // Skip brass badges that have their own light background
                const selfBg = parseRgba(style.backgroundColor);
                if (selfBg && selfBg[3] > 0.5) continue;
                const parentBg = el.parentElement ? parseRgba(window.getComputedStyle(el.parentElement).backgroundColor) : null;
                if (parentBg && parentBg[3] > 0.5 && luminance(parentBg[0], parentBg[1], parentBg[2]) > 0.3) continue;

                // Blend foreground with alpha over #0C2129
                const a = parsed[3];
                const fg: [number, number, number] = [
                    Math.round(parsed[0] * a + bg[0] * (1 - a)),
                    Math.round(parsed[1] * a + bg[1] * (1 - a)),
                    Math.round(parsed[2] * a + bg[2] * (1 - a)),
                ];
                const ratio = contrastRatio(fg, bg);
                const fontSize = parseFloat(style.fontSize);
                const minRatio = fontSize >= 24 ? 3.0 : 4.5;
                if (ratio < minRatio) {
                    const snippet = (el.textContent ?? '').trim().slice(0, 30);
                    issues.push(`Kontras rendah di permukaan ink (${ratio.toFixed(2)}:1 < ${minRatio}:1): "${snippet}" color=${style.color}`);
                }
            }
        }

        return issues;
    }, width);

    // Save screenshot
    await page.screenshot({
        path: resolve(SCREENSHOT_DIR, `${pageKey}-${viewportName}.png`),
        fullPage: false,
    });

    expect(result, `[${pageKey} @ ${viewportName}] temuan visual:\n${result.join('\n')}`).toEqual([]);
}

test.describe('H19 Visual & Responsive Browser Audit', () => {
    for (const vp of WIDTHS) {
        test(`Public pages @ ${vp.name}`, async ({ page }) => {
            await page.setViewportSize({ width: vp.width, height: vp.height });

            await page.goto('/', { waitUntil: 'load' });
            await page.evaluate(() => document.fonts?.ready);
            await auditPage(page, 'welcome', vp.name, vp.width);
            if (vp.name === '1280') {
                await page.screenshot({ path: resolve(SCREENSHOT_DIR, 'welcome-full-1280.png'), fullPage: true });
            }

            await page.goto('/login', { waitUntil: 'load' });
            await page.evaluate(() => document.fonts?.ready);
            await auditPage(page, 'login', vp.name, vp.width);
        });

        test(`Authenticated pages @ ${vp.name}`, async ({ page }) => {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await loginDemo(page);

            await page.goto('/dashboard', { waitUntil: 'load' });
            await page.evaluate(() => document.fonts?.ready);
            await auditPage(page, 'dashboard', vp.name, vp.width);

            await page.goto('/kasus', { waitUntil: 'load' });
            await page.evaluate(() => document.fonts?.ready);
            await auditPage(page, 'cases-index', vp.name, vp.width);

            await page.goto('/kasus/HK-2026-0001', { waitUntil: 'load' });
            await page.evaluate(() => document.fonts?.ready);
            await auditPage(page, 'cases-show', vp.name, vp.width);

            if (vp.name === '1280') {
                await page.goto('/korpus', { waitUntil: 'load' });
                await page.evaluate(() => document.fonts?.ready);
                await auditPage(page, 'corpus', vp.name, vp.width);
            }
        });
    }
});

test.describe('H19 Real E2E User Flow & Navigation Safety', () => {
    test('GET /logout redirects without 405 and unknown URL shows themed 404', async ({ page }) => {
        // Guest GET /logout -> redirects to /login (never 405)
        const guestLogoutResp = await page.goto('/logout');
        expect(guestLogoutResp?.status()).not.toBe(405);
        await expect(page).toHaveURL(/\/login$/);

        // Authenticated GET /logout -> never 405 and does not log out (redirect -> /login -> /dashboard)
        await loginDemo(page);
        const authLogoutResp = await page.goto('/logout');
        expect(authLogoutResp?.status()).not.toBe(405);
        await expect(page).toHaveURL(/\/dashboard$/);

        const notFoundResp = await page.goto('/halaman-tidak-ada-e2e');
        expect(notFoundResp?.status()).toBe(404);
        await expect(page.locator('body')).toContainText('HAKKU');
        await expect(page.locator('body')).toContainText('Halaman tidak ditemukan');
        await expect(page.locator('body')).not.toContainText('Oops! An Error Occurred');
    });

    test('Full flow: login demo -> open case -> check consent -> send -> reply rejected -> escalate ready', async ({ page }) => {
        await loginDemo(page);
        await page.goto('/kasus/HK-2026-0001');

        // Open approval modal & check mandatory consent
        await page.locator('button:has-text("Setujui & Kirim")').first().click();
        const modal = page.locator('[role="dialog"]').filter({ hasText: 'Konfirmasi sebelum mengirim' });
        await expect(modal).toBeVisible();

        const sendBtn = modal.locator('button:has-text("Kirim sekarang")');
        await expect(sendBtn).toBeDisabled();

        await modal.locator('input[name="consent"]').check();
        await expect(sendBtn).toBeEnabled();

        await Promise.all([
            page.waitForLoadState('networkidle'),
            sendBtn.click(),
        ]);

        // Status should now be Terkirim
        await expect(page.locator('body')).toContainText('Terkirim');

        // Simulate rejected reply -> escalate_ready
        const rejectReplyBtn = page.locator('form button:has-text("Ditolak")').first();
        await expect(rejectReplyBtn).toBeVisible();
        await Promise.all([
            page.waitForLoadState('networkidle'),
            rejectReplyBtn.click(),
        ]);

        // Should now be Siap naik tingkat
        await expect(page.locator('body')).toContainText('Siap naik tingkat');
        await expect(page.locator('body')).toContainText('Tinjau & setujui surat naik tingkat');
    });

    test('Desktop sidebar collapses to 72px icon rail and expands back to 256px', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await loginDemo(page);
        await page.goto('/dashboard');
        await page.waitForLoadState('networkidle');

        const sidebar = page.locator('[data-desktop-sidebar="true"]');
        const toggle = page.locator('[data-sidebar-toggle="true"]');

        await expect(sidebar).toBeVisible();
        await expect(toggle).toBeVisible();
        const expandedBox = await sidebar.boundingBox();
        expect(expandedBox?.width).toBeGreaterThanOrEqual(240);

        await toggle.click();
        await page.waitForTimeout(300);
        const collapsedBox = await sidebar.boundingBox();
        expect(collapsedBox?.width).toBeLessThanOrEqual(80);
        await page.screenshot({ path: resolve(SCREENSHOT_DIR, 'dashboard-collapsed-1280.png'), fullPage: false });

        await toggle.click();
        await page.waitForTimeout(300);
        const reExpandedBox = await sidebar.boundingBox();
        expect(reExpandedBox?.width).toBeGreaterThanOrEqual(240);
    });

    test('Sticky topbar stays pinned at top after scrolling to 1400px on 390 and 1280', async ({ page }) => {
        await loginDemo(page);

        for (const vp of [{ width: 390, height: 844 }, { width: 1280, height: 800 }]) {
            await page.setViewportSize(vp);
            await page.goto('/dashboard', { waitUntil: 'load' });
            await page.evaluate(() => document.fonts?.ready);

            const topbar = page.locator('[data-topbar="true"]');
            await expect(topbar).toBeVisible();

            const heightBefore = (await topbar.boundingBox())?.height ?? 0;
            expect(heightBefore).toBeGreaterThan(40);

            await page.evaluate(() => window.scrollTo({ top: 1400, behavior: 'instant' as ScrollBehavior }));
            await page.waitForTimeout(150);

            const boxScrolled = await topbar.boundingBox();
            expect(boxScrolled, `Topbar boundingBox @ ${vp.width}`).not.toBeNull();
            expect(boxScrolled!.y, `Topbar y @ ${vp.width} setelah scroll 1400px`).toBeLessThanOrEqual(2);
            expect(Math.abs(boxScrolled!.height - heightBefore), `Tinggi topbar @ ${vp.width} tidak berubah saat scrolled`).toBeLessThanOrEqual(1);
            await expect(topbar).toBeVisible();

            await expect(topbar).toHaveClass(/topbar-scrolled/);

            await page.evaluate(() => window.scrollTo({ top: 0, behavior: 'instant' as ScrollBehavior }));
            await page.waitForTimeout(150);
            const scrollYReset = await page.evaluate(() => window.scrollY);
            expect(scrollYReset).toBe(0);
        }
    });

    test('Escalation ladder panel does not overflow or overlap at 320, 390, 768, 1280, and 2560', async ({ page }) => {
        await loginDemo(page);

        for (const vp of [
            { width: 320, height: 740 },
            { width: 390, height: 844 },
            { width: 768, height: 1024 },
            { width: 1280, height: 800 },
            { width: 2560, height: 1080 },
        ]) {
            await page.setViewportSize(vp);
            await page.goto('/kasus/HK-2026-0001', { waitUntil: 'load' });
            await page.evaluate(() => document.fonts?.ready);

            const details = page.locator('details').filter({ hasText: 'Jalur pengaduan & batas waktu' }).first();
            const summary = details.locator('summary').first();
            await summary.scrollIntoViewIfNeeded();
            const isOpen = await details.getAttribute('open');
            if (isOpen === null) {
                await summary.click();
            }

            const ladder = details.locator('[data-escalation-ladder="true"]');
            await expect(ladder).toBeVisible();
            await ladder.evaluate((el) => el.scrollIntoView({ block: 'center', behavior: 'instant' as ScrollBehavior }));
            await page.waitForTimeout(150);

            const issues = await page.evaluate(() => {
                const errs: string[] = [];
                if (document.documentElement.scrollWidth > window.innerWidth + 1) {
                    errs.push(`Overflow horizontal halaman: ${document.documentElement.scrollWidth} > ${window.innerWidth}`);
                }

                const panel = document.querySelector('[data-escalation-ladder="true"]');
                if (!panel) return ['Panel tangga eskalasi tidak ditemukan'];

                if (panel.scrollWidth > panel.clientWidth + 1) {
                    errs.push(`Overflow horizontal panel: ${panel.scrollWidth} > ${panel.clientWidth}`);
                }

                const cards = Array.from(panel.querySelectorAll('[data-ladder-card="true"]'));
                if (cards.length < 3) {
                    errs.push(`Jumlah kartu tahap kurang dari 3: ${cards.length}`);
                }

                const cardRects = cards.map((card, idx) => {
                    const r = card.getBoundingClientRect();
                    if (card.scrollWidth > card.clientWidth + 1) {
                        errs.push(`Kartu ${idx + 1} overflow horizontal: ${card.scrollWidth} > ${card.clientWidth}`);
                    }
                    const items = Array.from(card.querySelectorAll('span, p')).map((el) => ({
                        label: (el.textContent ?? '').trim().slice(0, 32),
                        rect: el.getBoundingClientRect(),
                        el,
                    }));
                    for (const item of items) {
                        if (item.rect.right > r.right + 1 || item.rect.left < r.left - 1 || item.rect.bottom > r.bottom + 1) {
                            errs.push(`Teks keluar kartu ${idx + 1}: "${item.label}"`);
                        }
                    }
                    for (let i = 0; i < items.length; i++) {
                        for (let j = i + 1; j < items.length; j++) {
                            const a = items[i];
                            const b = items[j];
                            if (a.el.contains(b.el) || b.el.contains(a.el)) continue;
                            const ox = Math.max(0, Math.min(a.rect.right, b.rect.right) - Math.max(a.rect.left, b.rect.left));
                            const oy = Math.max(0, Math.min(a.rect.bottom, b.rect.bottom) - Math.max(a.rect.top, b.rect.top));
                            if (ox > 1 && oy > 1) {
                                errs.push(`Teks bertumpang tindih dalam kartu ${idx + 1}: "${a.label}" vs "${b.label}" (${Math.round(ox)}x${Math.round(oy)}px)`);
                            }
                        }
                    }
                    return r;
                });

                for (let i = 0; i < cardRects.length; i++) {
                    for (let j = i + 1; j < cardRects.length; j++) {
                        const a = cardRects[i];
                        const b = cardRects[j];
                        const ox = Math.max(0, Math.min(a.right, b.right) - Math.max(a.left, b.left));
                        const oy = Math.max(0, Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top));
                        if (ox > 1 && oy > 1) {
                            errs.push(`Kartu ${i + 1} bertumpang tindih dengan kartu ${j + 1} (${Math.round(ox)}x${Math.round(oy)}px)`);
                        }
                    }
                }

                return errs;
            });

            if (vp.width === 390 || vp.width === 1280) {
                await page.screenshot({
                    path: resolve(SCREENSHOT_DIR, `cases-show-ladder-${vp.width}.png`),
                    fullPage: false,
                });
            }

            expect(issues, `[cases-show ladder @ ${vp.width}] temuan:\n${issues.join('\n')}`).toEqual([]);
        }
    });

    test('Notification dropdown opens without URL change, handles focus/Escape, empty robot, and captures H23 screenshots', async ({ page }) => {
        // Login brand screenshot
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/login', { waitUntil: 'load' });
        await page.evaluate(() => document.fonts?.ready);
        await expect(page.locator('img[alt="Logo HakKu"]')).toBeVisible();
        await page.screenshot({ path: resolve(SCREENSHOT_DIR, 'login-brand-1280.png'), fullPage: false });

        // Sign in as demo user (has real pending notifications)
        await page.fill('#email', DEMO_EMAIL);
        await page.fill('#password', DEMO_PASSWORD);
        await Promise.all([
            page.waitForURL('**/dashboard'),
            page.click('button[type="submit"]'),
        ]);

        for (const vp of [{ width: 1280, height: 800 }, { width: 390, height: 844 }, { width: 320, height: 740 }]) {
            await page.setViewportSize(vp);
            await page.goto('/dashboard', { waitUntil: 'load' });
            await page.evaluate(() => document.fonts?.ready);

            const urlBefore = page.url();
            const toggle = page.locator('[data-notif-toggle="true"]');
            const panel = page.locator('[data-notif-panel="true"]');

            await expect(toggle).toBeVisible();
            await expect(panel).toBeHidden();

            await toggle.click();
            await expect(panel).toBeVisible();
            await expect(toggle).toHaveAttribute('aria-expanded', 'true');
            expect(page.url()).toBe(urlBefore);

            // Real case link present
            await expect(panel.locator('a[href*="/kasus/HK-"]').first()).toBeVisible();

            // Check no horizontal overflow and safe margin on mobile
            const panelCheck = await page.evaluate((vw) => {
                const errs: string[] = [];
                if (document.documentElement.scrollWidth > vw + 1) {
                    errs.push(`Overflow horizontal halaman: ${document.documentElement.scrollWidth} > ${vw}`);
                }
                const el = document.querySelector('[data-notif-panel="true"]');
                if (!el) return ['Panel notifikasi hilang'];
                const r = el.getBoundingClientRect();
                if (r.right > vw + 1) errs.push(`Panel keluar kanan: ${r.right} > ${vw}`);
                if (r.left < (vw <= 390 ? 11 : -1)) errs.push(`Margin kiri panel terlalu rapat: ${r.left}px`);
                return errs;
            }, vp.width);
            expect(panelCheck, `[notif @ ${vp.width}]`).toEqual([]);

            if (vp.width === 1280 || vp.width === 390) {
                await page.waitForTimeout(200);
                await page.screenshot({ path: resolve(SCREENSHOT_DIR, `dashboard-notif-open-${vp.width}.png`), fullPage: false });
            }

            // Escape closes panel & returns focus to bell button
            await page.keyboard.press('Escape');
            await expect(panel).toBeHidden();
            await expect(toggle).toBeFocused();
        }

        // Print kop screenshot
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/kasus/HK-2026-0001/surat/1/cetak', { waitUntil: 'load' });
        await page.evaluate(() => document.fonts?.ready);
        await expect(page.locator('img[alt="Logo HakKu"]')).toBeVisible();
        await page.screenshot({ path: resolve(SCREENSHOT_DIR, 'print-kop-1280.png'), fullPage: false });

        // Empty notification state via fresh registered user (no mutation of demo seed)
        const freshEmail = `kosong-${Date.now()}@hakku.test`;
        await page.context().clearCookies();
        await page.goto('/register', { waitUntil: 'load' });
        await page.fill('#name', 'Pengguna Kosong');
        await page.fill('#email', freshEmail);
        await page.fill('#password', 'password123');
        await page.fill('#password_confirmation', 'password123');
        await Promise.all([
            page.waitForURL('**/dashboard'),
            page.click('button[type="submit"]'),
        ]);
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.evaluate(() => document.fonts?.ready);

        await expect(page.locator('[data-notif-dot="true"]')).toHaveCount(0);
        await page.locator('[data-notif-toggle="true"]').click();
        const emptyPanel = page.locator('[data-notif-panel="true"]');
        await expect(emptyPanel).toBeVisible();
        await expect(emptyPanel.locator('[data-notif-empty="true"]')).toBeVisible();
        await expect(emptyPanel).toContainText('Semua tenang. Tidak ada yang menunggu keputusanmu.');
        await page.waitForTimeout(250);
        await page.screenshot({ path: resolve(SCREENSHOT_DIR, 'dashboard-notif-empty-1280.png'), fullPage: false });
    });
});
