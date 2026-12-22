import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import path from 'node:path';
import {
    AUTH_DIR,
    BASE_URL,
    ROOT_DIR,
    VIEWPORTS,
    checkRedirect,
    createStorageStates,
    ensureDir,
    ensureServer,
    fetchDbTargets,
    getJobs,
    parseArgs,
    preparePage,
} from './shared-pages.mjs';

const AUDIT_DIR = path.join(ROOT_DIR, 'audit');
const REPORT_JSON = path.join(AUDIT_DIR, 'report.json');
const BASELINE_JSON = path.join(AUDIT_DIR, 'baseline.json');
const REPORT_MD = path.join(AUDIT_DIR, 'REPORT.md');

const ALLOWED_FONTS = new Set([
    'plus jakarta sans',
    'outfit',
    'playfair display',
    'caveat',
]);

// Token resmi (STYLEGUIDE / design-tokens) + warna dasar & semantik status (badge, toast, action-button, stat-card)
const ALLOWED_COLOR_HEXES = new Set([
    // Design tokens
    '#1E3F20', '#142B16', '#265029', '#E8EFE9', '#F7F7F2', '#E2EAE3',
    '#19231A', '#526054', '#5C6B5F', '#F59E0B', '#D97706',
    // Base
    '#FFFFFF', '#000000',
    // Semantic Tailwind status/neutral palettes (slate, emerald, sky, amber, rose, purple, blue)
    '#F8FAFC', '#F1F5F9', '#E2E8F0', '#CBD5E1', '#94A3B8', '#64748B', '#475569', '#334155', '#1E293B', '#0F172A',
    '#ECFDF5', '#D1FAE5', '#A7F3D0', '#6EE7B7', '#34D399', '#10B981', '#059669', '#047857', '#065F46', '#064E3B',
    '#F0F9FF', '#E0F2FE', '#BAE6FD', '#7DD3FC', '#0284C7', '#0369A1', '#075985',
    '#FFFBEB', '#FEF3C7', '#FDE68A', '#FBBF24', '#B45309', '#92400E', '#78350F',
    '#FFF1F2', '#FFE4E6', '#FECDD3', '#F43F5E', '#E11D48', '#BE123C', '#9F1239', '#881337',
    '#FAF5FF', '#F3E8FF', '#E9D5FF', '#A855F7', '#7E22CE', '#6B21A8',
    '#EFF6FF', '#DBEAFE', '#BFDBFE', '#3B82F6', '#1D4ED8', '#1E40AF',
]);

// Warna merek metode pembayaran yang diizinkan (chip BRI, DANA, Cash)
const BRAND_COLOR_HEXES = new Set([
    '#00529C', // BRI
    '#0369A1', // DANA (bg-sky-700)
    '#047857', // Cash (bg-emerald-700)
]);

async function runDomAudit(page, isMobile) {
    return await page.evaluate(({ isMobileView, allowedHexes, brandHexes, allowedFonts }) => {
        const allowedHexSet = new Set(allowedHexes);
        const brandHexSet = new Set(brandHexes);
        const allowedFontSet = new Set(allowedFonts);

        function getSelector(el) {
            if (!el || el.nodeType !== 1) return '';
            if (el.id) return `#${el.id}`;
            const tag = el.tagName.toLowerCase();
            const cls = typeof el.className === 'string'
                ? el.className.trim().split(/\s+/).filter((c) => c && !c.includes(':')).slice(0, 2).join('.')
                : '';
            return cls ? `${tag}.${cls}` : tag;
        }

        function isVisible(el) {
            if (!el || el.nodeType !== 1) return false;
            const style = window.getComputedStyle(el);
            if (style.display === 'none' || style.visibility === 'hidden' || parseFloat(style.opacity) === 0) return false;
            const rect = el.getBoundingClientRect();
            return rect.width > 0 && rect.height > 0;
        }

        function rgbToHex(rgb) {
            if (!rgb || rgb === 'transparent' || rgb === 'rgba(0, 0, 0, 0)') return null;
            const m = rgb.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?\)$/i);
            if (!m) return rgb.toUpperCase();
            const a = m[4] !== undefined ? parseFloat(m[4]) : 1;
            if (a === 0) return null;
            const hex = '#' + [m[1], m[2], m[3]].map((n) => Number(n).toString(16).padStart(2, '0')).join('').toUpperCase();
            return a < 1 ? `${hex}@${a.toFixed(2)}` : hex;
        }

        // 2. Horizontal Overflow
        const docWidth = document.documentElement.scrollWidth;
        const winWidth = window.innerWidth;
        const hasOverflow = docWidth > winWidth;
        const overflowEls = [];
        if (hasOverflow) {
            for (const el of document.querySelectorAll('body *')) {
                if (!isVisible(el)) continue;
                const r = el.getBoundingClientRect();
                if (r.right > winWidth + 1 || el.scrollWidth > winWidth + 1) {
                    overflowEls.push({
                        selector: getSelector(el),
                        width: Math.round(Math.max(r.width, el.scrollWidth)),
                    });
                }
            }
            overflowEls.sort((a, b) => b.width - a.width);
        }

        // 3. Broken Images
        const brokenImages = [];
        for (const img of document.querySelectorAll('img')) {
            const style = window.getComputedStyle(img);
            if (style.display === 'none') continue;
            if (img.complete && img.naturalWidth === 0) {
                brokenImages.push({
                    src: img.getAttribute('src') || '',
                    alt: img.getAttribute('alt') || '',
                });
            }
        }

        // 4. Small Text (< 12px)
        const smallText = [];
        const allEls = document.querySelectorAll('body *');
        for (const el of allEls) {
            if (!isVisible(el)) continue;
            const hasDirectText = Array.from(el.childNodes).some(
                (n) => n.nodeType === 3 && n.textContent.trim().length > 0
            );
            if (!hasDirectText) continue;
            const fs = parseFloat(window.getComputedStyle(el).fontSize);
            if (fs > 0 && fs < 12) {
                smallText.push({
                    selector: getSelector(el),
                    text: el.textContent.trim().replace(/\s+/g, ' ').slice(0, 40),
                    fontSize: `${fs}px`,
                });
            }
        }

        // 6. Touch Targets on Mobile (< 40x40), kecualikan tautan inline di dalam paragraf
        const smallTouchTargets = [];
        if (isMobileView) {
            for (const el of document.querySelectorAll('a, button, input:not([type="hidden"]), select, textarea, [role="button"]')) {
                if (!isVisible(el)) continue;
                if (el.classList.contains('sr-only')) continue;
                if (el.tagName === 'A' && el.closest('p')) continue;
                const r = el.getBoundingClientRect();
                if (r.width < 40 || r.height < 40) {
                    smallTouchTargets.push({
                        selector: getSelector(el),
                        width: Math.round(r.width),
                        height: Math.round(r.height),
                        size: `${Math.round(r.width)}x${Math.round(r.height)}`,
                        text: (el.innerText || el.getAttribute('aria-label') || el.getAttribute('title') || '').trim().slice(0, 30),
                    });
                }
            }
        }

        // 7. Fonts
        const fontCounts = {};
        const nonTokenFonts = new Set();
        for (const el of allEls) {
            if (!isVisible(el)) continue;
            const ff = window.getComputedStyle(el).fontFamily || '';
            const primary = ff.split(',')[0].replace(/["']/g, '').trim();
            if (!primary) continue;
            fontCounts[primary] = (fontCounts[primary] || 0) + 1;
            if (!allowedFontSet.has(primary.toLowerCase())) {
                nonTokenFonts.add(primary);
            }
        }

        // 8. Colors
        const nonTokenColors = new Map();
        let excludedBrandColorsCount = 0;
        for (const el of allEls) {
            if (!isVisible(el)) continue;
            const st = window.getComputedStyle(el);
            for (const prop of ['color', 'backgroundColor', 'borderTopColor']) {
                const hex = rgbToHex(st[prop]);
                if (!hex) continue;
                const baseHex = hex.split('@')[0];
                if (hex.includes('@')) continue; // skip semi-transparent rgba overlays
                if (brandHexSet.has(baseHex)) {
                    excludedBrandColorsCount++;
                    continue;
                }
                if (!allowedHexSet.has(baseHex)) {
                    const key = `${prop}:${baseHex}`;
                    const cur = nonTokenColors.get(key) || { prop, color: baseHex, count: 0, sampleSelector: getSelector(el) };
                    cur.count++;
                    nonTokenColors.set(key, cur);
                }
            }
        }
        const topNonTokenColors = Array.from(nonTokenColors.values())
            .sort((a, b) => b.count - a.count);

        // 9. Forbidden Characters in UI Text
        const forbiddenChars = [];
        const forbiddenRegex = /[→←✓]|&rarr;|[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}]/u;
        for (const el of allEls) {
            if (!isVisible(el)) continue;
            if (el.tagName === 'SCRIPT' || el.tagName === 'STYLE') continue;
            const directText = Array.from(el.childNodes)
                .filter((n) => n.nodeType === 3)
                .map((n) => n.textContent)
                .join('');
            if (directText && forbiddenRegex.test(directText)) {
                forbiddenChars.push({
                    selector: getSelector(el),
                    snippet: directText.trim().replace(/\s+/g, ' ').slice(0, 50),
                });
            }
        }

        // 10. Heading Structure
        const headings = Array.from(document.querySelectorAll('h1, h2, h3, h4, h5, h6'))
            .filter((el) => isVisible(el))
            .map((el) => ({ level: Number(el.tagName[1]), selector: getSelector(el) }));
        const h1Count = headings.filter((h) => h.level === 1).length;
        const headingJumps = [];
        for (let i = 1; i < headings.length; i++) {
            if (headings[i].level - headings[i - 1].level > 1) {
                headingJumps.push(`h${headings[i - 1].level} -> h${headings[i].level} (${headings[i].selector})`);
            }
        }

        // 11. Empty Elements (abaikan elemen dekoratif aria-hidden="true" / pointer-events-none / input form)
        const emptyElements = [];
        for (const el of document.querySelectorAll('button, [role="button"], .rounded-full')) {
            if (!isVisible(el)) continue;
            if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.tagName === 'SELECT') continue;
            if (el.closest('[aria-hidden="true"]') || el.closest('.pointer-events-none') || window.getComputedStyle(el).pointerEvents === 'none') {
                continue;
            }
            if (el.tagName === 'BUTTON' || el.getAttribute('role') === 'button') {
                const txt = (el.innerText || '').trim();
                const hasLabel = !!(el.getAttribute('aria-label') || el.getAttribute('title') || txt);
                if (!hasLabel) {
                    emptyElements.push({ type: 'button-no-label', selector: getSelector(el) });
                }
            } else if (el.classList.contains('rounded-full') && el.children.length === 0 && !(el.innerText || '').trim()) {
                const r = el.getBoundingClientRect();
                if (r.width > 16 && r.height > 16) {
                    emptyElements.push({ type: 'empty-pill', selector: getSelector(el) });
                }
            }
        }

        return {
            overflow: { hasOverflow, docWidth, winWidth, elements: overflowEls.slice(0, 5) },
            brokenImages,
            smallText: { count: smallText.length, samples: smallText.slice(0, 5) },
            smallTouchTargets: { count: smallTouchTargets.length, all: smallTouchTargets, samples: smallTouchTargets.slice(0, 5) },
            fonts: { used: Object.keys(fontCounts), nonToken: Array.from(nonTokenFonts) },
            nonTokenColors: topNonTokenColors,
            excludedBrandColorsCount,
            forbiddenChars: { count: forbiddenChars.length, samples: forbiddenChars.slice(0, 5) },
            headings: { h1Count, jumps: headingJumps.slice(0, 5) },
            emptyElements: { count: emptyElements.length, samples: emptyElements.slice(0, 5) },
        };
    }, {
        isMobileView: isMobile,
        allowedHexes: Array.from(ALLOWED_COLOR_HEXES),
        brandHexes: Array.from(BRAND_COLOR_HEXES),
        allowedFonts: Array.from(ALLOWED_FONTS),
    });
}

function summarizeItemCounts(item) {
    if (item.redirected) {
        return {
            httpNetCount: 0, ovflCount: 0, imgCount: 0, smallTextCount: 0,
            contrastCount: 0, axeOtherCount: 0, touchCount: 0, fontCount: 0,
            colorCount: 0, charCount: 0, headingCount: 0, emptyCount: 0, total: 0,
        };
    }
    const httpNetCount = (item.httpStatus >= 400 ? 1 : 0) + item.consoleErrors.length + item.failedRequests.length;
    const ovflCount = item.dom.overflow.hasOverflow ? 1 : 0;
    const imgCount = item.dom.brokenImages.length;
    const smallTextCount = item.dom.smallText.count;
    const contrastCount = item.axe.colorContrastCount;
    const axeOtherCount = item.axe.otherCount;
    const touchCount = item.dom.smallTouchTargets.count;
    const fontCount = item.dom.fonts.nonToken.length;
    const colorCount = item.dom.nonTokenColors.length;
    const charCount = item.dom.forbiddenChars.count;
    const headingCount = (item.dom.headings.h1Count !== 1 ? 1 : 0) + item.dom.headings.jumps.length;
    const emptyCount = item.dom.emptyElements.count;
    return {
        httpNetCount,
        ovflCount,
        imgCount,
        smallTextCount,
        contrastCount,
        axeOtherCount,
        touchCount,
        fontCount,
        colorCount,
        charCount,
        headingCount,
        emptyCount,
        total: httpNetCount + ovflCount + imgCount + smallTextCount + contrastCount + axeOtherCount + touchCount + fontCount + colorCount + charCount + headingCount + emptyCount,
    };
}

function buildFindingsSet(results) {
    const keys = new Set();
    for (const r of results) {
        const id = `${r.viewport}:${r.prefix}`;
        if (r.redirected) {
            keys.add(`${id}|redirect|${r.expectedPath}->${r.finalPath}`);
            continue;
        }
        if (r.httpStatus >= 400) keys.add(`${id}|http|${r.httpStatus}`);
        for (const e of r.consoleErrors) keys.add(`${id}|console|${e.slice(0, 80)}`);
        for (const f of r.failedRequests) keys.add(`${id}|req|${f.url}`);
        if (r.dom.overflow.hasOverflow) keys.add(`${id}|overflow|${r.dom.overflow.docWidth}`);
        for (const img of r.dom.brokenImages) keys.add(`${id}|img|${img.src}`);
        for (const v of r.axe.colorContrastTop) keys.add(`${id}|contrast|${v.selector}`);
        for (const v of r.axe.otherTop) keys.add(`${id}|axe:${v.id}|${v.selector}`);
        for (const s of r.dom.smallText.samples) keys.add(`${id}|smallText|${s.selector}`);
        for (const t of r.dom.smallTouchTargets.samples) keys.add(`${id}|touch|${t.selector}`);
        for (const fn of r.dom.fonts.nonToken) keys.add(`${id}|font|${fn}`);
        for (const c of r.dom.nonTokenColors) keys.add(`${id}|color|${c.prop}:${c.color}`);
        for (const fc of r.dom.forbiddenChars.samples) keys.add(`${id}|char|${fc.selector}:${fc.snippet}`);
        if (r.dom.headings.h1Count !== 1) keys.add(`${id}|h1|${r.dom.headings.h1Count}`);
        for (const j of r.dom.headings.jumps) keys.add(`${id}|hjump|${j}`);
        for (const em of r.dom.emptyElements.samples) keys.add(`${id}|empty|${em.type}:${em.selector}`);
    }
    return keys;
}

function generateReportMarkdown(results, baselineResults, isNewBaseline) {
    const redirectedResults = results.filter((r) => r.redirected);
    const measuredResults = results.filter((r) => !r.redirected);
    const lines = [
        '# Laporan Audit UI Otomatis — Jeep Wukirsari',
        '',
        `Dihasilkan: ${new Date().toISOString()} | Total halaman × viewport: **${results.length}** | **TERALIHKAN**: **${redirectedResults.length}**`,
        '',
    ];

    if (redirectedResults.length > 0) {
        lines.push('## Halaman TERALIHKAN (tidak diukur)');
        for (const r of redirectedResults) {
            lines.push(`- **TERALIHKAN** \`${r.viewport}/${r.prefix}\`: \`${r.expectedPath}\` -> \`${r.finalPath}\``);
        }
        lines.push('');
    }

    if (baselineResults && !isNewBaseline) {
        const prevKeys = buildFindingsSet(baselineResults);
        const curKeys = buildFindingsSet(results);
        const added = [...curKeys].filter((k) => !prevKeys.has(k));
        const resolved = [...prevKeys].filter((k) => !curKeys.has(k));
        const unchanged = [...curKeys].filter((k) => prevKeys.has(k)).length;
        lines.push('## Perubahan sejak baseline');
        lines.push(`- **Temuan BARU**: ${added.length}`);
        lines.push(`- **Temuan TERSELESAIKAN**: ${resolved.length}`);
        lines.push(`- **Temuan Tetap**: ${unchanged}`);
        if (added.length > 0) {
            lines.push(`- Contoh baru: ${added.slice(0, 3).map((x) => `\`${x}\``).join(', ')}`);
        }
        if (resolved.length > 0) {
            lines.push(`- Contoh selesai: ${resolved.slice(0, 3).map((x) => `\`${x}\``).join(', ')}`);
        }
        lines.push('');
    }

    lines.push('## Ringkasan per Halaman');
    lines.push('| Halaman | VP | HTTP/Net | Ovfl | Img | <12px | Kontras | Axe | Touch | Font | Warna | Char | H1/Lvl | Empty |');
    lines.push('| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |');
    for (const r of results) {
        if (r.redirected) {
            lines.push(`| \`${r.prefix}\` | ${r.viewport} | TERALIHKAN (\`${r.expectedPath}\` -> \`${r.finalPath}\`) | - | - | - | - | - | - | - | - | - | - | - |`);
            continue;
        }
        const c = summarizeItemCounts(r);
        lines.push(`| \`${r.prefix}\` | ${r.viewport} | ${c.httpNetCount} | ${c.ovflCount} | ${c.imgCount} | ${c.smallTextCount} | ${c.contrastCount} | ${c.axeOtherCount} | ${c.touchCount} | ${c.fontCount} | ${c.colorCount} | ${c.charCount} | ${c.headingCount} | ${c.emptyCount} |`);
    }
    lines.push('');

    // Aggregate top 5 examples per non-zero category ordered by severity
    const categories = [
        {
            title: '1. Error HTTP / Console / Request Gagal',
            collect: (r) => [
                ...(r.httpStatus >= 400 ? [`\`${r.viewport}/${r.prefix}\`: HTTP ${r.httpStatus}`] : []),
                ...r.consoleErrors.map((e) => `\`${r.viewport}/${r.prefix}\` console: ${e.slice(0, 80)}`),
                ...r.failedRequests.map((f) => `\`${r.viewport}/${r.prefix}\` failed: ${f.url} (${f.reason})`),
            ],
        },
        {
            title: '2. Overflow Horizontal',
            collect: (r) => r.dom.overflow.hasOverflow
                ? [`\`${r.viewport}/${r.prefix}\` (${r.dom.overflow.docWidth}px > ${r.dom.overflow.winWidth}px): ${r.dom.overflow.elements.map((e) => `${e.selector} (${e.width}px)`).join(', ')}`]
                : [],
        },
        {
            title: '3. Gambar Rusak (naturalWidth = 0)',
            collect: (r) => r.dom.brokenImages.map((img) => `\`${r.viewport}/${r.prefix}\`: \`${img.src}\` (alt: "${img.alt}")`),
        },
        {
            title: '4. Kontras Warna (axe color-contrast)',
            collect: (r) => r.axe.colorContrastTop.map((v) => `\`${r.viewport}/${r.prefix}\` \`${v.selector}\`: ${v.summary}`),
        },
        {
            title: '5. Aksesibilitas Axe Lainnya',
            collect: (r) => r.axe.otherTop.map((v) => `\`${r.viewport}/${r.prefix}\` [${v.id}] \`${v.selector}\``),
        },
        {
            title: '6. Teks Kecil (< 12px)',
            collect: (r) => r.dom.smallText.samples.map((s) => `\`${r.viewport}/${r.prefix}\` \`${s.selector}\` (${s.fontSize}): "${s.text}"`),
        },
        {
            title: '7. Target Sentuh Mobile (< 40x40px)',
            collect: (r) => r.dom.smallTouchTargets.samples.map((t) => `\`${r.viewport}/${r.prefix}\` \`${t.selector}\` (${t.size}) "${t.text}"`),
        },
        {
            title: '8. Font di Luar Token',
            collect: (r) => r.dom.fonts.nonToken.map((fn) => `\`${r.viewport}/${r.prefix}\`: \`${fn}\``),
        },
        {
            title: '9. Warna di Luar Token (Top Pemakaian)',
            collect: (r) => r.dom.nonTokenColors.slice(0, 2).map((c) => `\`${r.viewport}/${r.prefix}\` ${c.prop} \`${c.color}\` (${c.count}x, cth: \`${c.sampleSelector}\`)`),
        },
        {
            title: '10. Karakter Terlarang di Teks UI',
            collect: (r) => r.dom.forbiddenChars.samples.map((f) => `\`${r.viewport}/${r.prefix}\` \`${f.selector}\`: "${f.snippet}"`),
        },
        {
            title: '11. Struktur Heading (H1 != 1 atau Loncatan)',
            collect: (r) => [
                ...(r.dom.headings.h1Count !== 1 ? [`\`${r.viewport}/${r.prefix}\`: h1 count = ${r.dom.headings.h1Count}`] : []),
                ...r.dom.headings.jumps.map((j) => `\`${r.viewport}/${r.prefix}\`: ${j}`),
            ],
        },
        {
            title: '12. Elemen Kosong',
            collect: (r) => r.dom.emptyElements.samples.map((e) => `\`${r.viewport}/${r.prefix}\` [${e.type}] \`${e.selector}\``),
        },
    ];

    lines.push('## Detail Temuan Non-Nol (Maks. 5 Contoh per Kategori)');
    for (const cat of categories) {
        const items = [];
        for (const r of measuredResults) {
            items.push(...cat.collect(r));
        }
        if (items.length === 0) continue;
        lines.push(`### ${cat.title} (${items.length} temuan sampel/grup)`);
        for (const ex of items.slice(0, 5)) {
            lines.push(`- ${ex}`);
        }
    }

    // Rincian pelanggaran axe per ID aturan untuk halaman Pengaturan admin
    const settingsResults = measuredResults.filter((r) => r.prefix.includes('admin-settings') && r.axe.otherByRule && Object.keys(r.axe.otherByRule).length > 0);
    if (settingsResults.length > 0) {
        lines.push('');
        lines.push('### Rincian Pelanggaran Axe Halaman Pengaturan Admin');
        for (const r of settingsResults) {
            const breakdown = Object.entries(r.axe.otherByRule).map(([rule, cnt]) => `${rule}: ${cnt}`).join(', ');
            lines.push(`- \`${r.viewport}/${r.prefix}\`: ${breakdown}`);
        }
    }

    // === AGREGAT SITUS-WIDE ===
    lines.push('');
    lines.push('## Agregat Situs-Wide');

    // a. Kontras per pasangan (fg, bg, ratio)
    const contrastMap = new Map();
    for (const r of measuredResults) {
        for (const v of (r.axe.colorContrastAll || [])) {
            const key = `${v.fg}|${v.bg}|${v.ratio}`;
            const cur = contrastMap.get(key) || { fg: v.fg, bg: v.bg, ratio: v.ratio, count: 0, selectors: new Map() };
            cur.count++;
            cur.selectors.set(v.selector, (cur.selectors.get(v.selector) || 0) + 1);
            contrastMap.set(key, cur);
        }
    }
    const contrastGroups = Array.from(contrastMap.values()).sort((a, b) => b.count - a.count);
    lines.push(`### a. Kontras Warna (${contrastGroups.length} pasangan unik)`);
    if (contrastGroups.length === 0) {
        lines.push('- 0 pelanggaran kontras.');
    } else {
        for (const g of contrastGroups.slice(0, 15)) {
            const topSel = Array.from(g.selectors.entries()).sort((a, b) => b[1] - a[1]).slice(0, 3).map(([s]) => `\`${s}\``).join(', ');
            lines.push(`- **${g.count}x** (${g.fg} di atas ${g.bg}, rasio ${g.ratio}): ${topSel}`);
        }
    }

    // b. Warna di luar token (daftar lengkap dikelompokkan per warna)
    const classifyColor = (hex) => {
        const neutralHexes = new Set(['#E5E7EB', '#D1D5DB', '#9CA3AF', '#6B7280', '#4B5563', '#374151', '#1F2937', '#111827', '#F3F4F6', '#F9FAFB', '#E2EAE3', '#F4F6F8']);
        if (neutralHexes.has(hex)) return 'netral slate/gray';
        const semanticHexes = new Set(['#FACC15', '#FEF08A', '#FDE047', '#EAB308', '#CA8A04', '#A16207', '#14532D', '#166534', '#15803D', '#16A34A', '#22C55E', '#4ADE80', '#86EFAC', '#DCFCE7', '#F0FDF4', '#FCA5A5', '#F87171', '#EF4444', '#DC2626', '#991B1B', '#FEE2E2', '#FEF2F2', '#FDBA74', '#FB923C', '#F97316', '#EA580C', '#C2410C', '#FFEDD5', '#FFF7ED', '#818CF8', '#6366F1', '#4F46E5', '#4338CA', '#E0E7FF', '#EEF2FF']);
        if (semanticHexes.has(hex)) return 'semantik status';
        return 'lainnya';
    };
    const colorMap = new Map();
    for (const r of measuredResults) {
        for (const c of (r.dom.nonTokenColors || [])) {
            const cur = colorMap.get(c.color) || { color: c.color, total: 0, pages: new Set(), selectors: new Set() };
            cur.total += c.count;
            cur.pages.add(`${r.viewport}/${r.prefix}`);
            if (cur.selectors.size < 3) cur.selectors.add(c.sampleSelector);
            colorMap.set(c.color, cur);
        }
    }
    const colorGroups = Array.from(colorMap.values()).sort((a, b) => b.total - a.total);
    lines.push(`### b. Warna di Luar Token (${colorGroups.length} warna unik)`);
    for (const g of colorGroups) {
        lines.push(`- \`${g.color}\` [${classifyColor(g.color)}]: **${g.total}x** di ${g.pages.size} halaman — ${Array.from(g.selectors).map((s) => `\`${s}\``).join(', ')}`);
    }

    // c. Axe per ID aturan untuk SEMUA halaman
    const allRuleMap = new Map();
    for (const r of measuredResults) {
        for (const [ruleId, cnt] of Object.entries(r.axe.otherByRule || {})) {
            const cur = allRuleMap.get(ruleId) || { count: 0, samples: new Set() };
            cur.count += cnt;
            for (const s of (r.axe.otherByRuleSamples?.[ruleId] || [])) {
                if (cur.samples.size < 3) cur.samples.add(s);
            }
            allRuleMap.set(ruleId, cur);
        }
    }
    lines.push('### c. Axe Semua Halaman (per Rule ID)');
    if (allRuleMap.size === 0) {
        lines.push('- 0 pelanggaran axe di seluruh halaman.');
    } else {
        const sortedRules = Array.from(allRuleMap.entries()).sort((a, b) => b[1].count - a[1].count);
        for (const [ruleId, info] of sortedRules) {
            lines.push(`- \`${ruleId}\`: **${info.count}x** — ${Array.from(info.samples).map((s) => `\`${s}\``).join(', ')}`);
        }
    }

    // d. Target sentuh mobile (top 10 kelompok komponen/selector, tanpa tautan inline di paragraf)
    const touchMap = new Map();
    for (const r of measuredResults.filter((x) => x.viewport === 'mobile')) {
        for (const t of (r.dom.smallTouchTargets.all || [])) {
            const cur = touchMap.get(t.selector) || { selector: t.selector, count: 0, sumW: 0, sumH: 0 };
            cur.count++;
            cur.sumW += t.width || 0;
            cur.sumH += t.height || 0;
            touchMap.set(t.selector, cur);
        }
    }
    const touchGroups = Array.from(touchMap.values()).sort((a, b) => b.count - a.count).slice(0, 10);
    lines.push('### d. Target Sentuh Mobile < 40x40px (Top 10 Kelompok)');
    if (touchGroups.length === 0) {
        lines.push('- 0 target sentuh < 40x40px.');
    } else {
        for (const g of touchGroups) {
            lines.push(`- \`${g.selector}\`: **${g.count}x** (rata-rata ${Math.round(g.sumW / g.count)}x${Math.round(g.sumH / g.count)}px)`);
        }
    }

    const excludedPermPolicyCount = measuredResults.reduce((acc, r) => acc + (r.excludedConsolePermissionsPolicyCount || 0), 0);
    const excludedBrandColorsTotal = measuredResults.reduce((acc, r) => acc + (r.dom?.excludedBrandColorsCount || 0), 0);
    lines.push('### e. Pengecualian Konsol False Positive & Warna Merek');
    lines.push(`- Pesan konsol \`Permissions policy\` kamera pada \`21-admin-scanner\` di peramban headless tanpa kamera dikecualikan: **${excludedPermPolicyCount} kasus**.`);
    lines.push(`- Warna merek metode pembayaran (\`#00529C\` BRI, \`#0369A1\` DANA, \`#047857\` Cash) dikecualikan: **${excludedBrandColorsTotal} kasus**.`);
    lines.push('');
    return lines.join('\n');
}

async function run() {
    const args = parseArgs(process.argv.slice(2));
    const dummyTargets = { packageSlug: '{slug}', pendingCode: '{code}', successCode: '{code}', dpCode: '{code}' };

    if (args.list) {
        console.log('Daftar halaman yang tersedia untuk --only:');
        for (const j of getJobs(dummyTargets)) {
            console.log(`  ${j.num}  ${j.name.padEnd(28)} (${j.url}) — ${j.state}`);
        }
        return;
    }

    ensureDir(AUDIT_DIR);
    const serverProc = await ensureServer();
    const targets = fetchDbTargets();
    let jobs = getJobs(targets);

    if (Array.isArray(args.only) && args.only.length > 0) {
        const filters = new Set(args.only.map((f) => f.toLowerCase()));
        jobs = jobs.filter((j) =>
            filters.has(j.num.toLowerCase()) ||
            filters.has(j.name.toLowerCase()) ||
            filters.has(j.prefix.toLowerCase())
        );
        if (jobs.length === 0) {
            console.error('Tidak ada halaman yang cocok dengan --only:', args.only.join(', '));
            process.exit(1);
        }
    }

    const needUser = jobs.some((j) => j.auth === 'user');
    const needAdmin = jobs.some((j) => j.auth === 'admin');
    const browser = await chromium.launch({ headless: true });
    const results = [];

    try {
        await createStorageStates(browser, needUser, needAdmin);

        for (const vp of VIEWPORTS) {
            console.log(`\n=== Auditing viewport: ${vp.name} (${vp.width}x${vp.height}) ===`);

            for (const authType of ['guest', 'user', 'admin']) {
                const authJobs = jobs.filter((j) => j.auth === authType);
                if (authJobs.length === 0) continue;

                const ctxOpts = {
                    viewport: { width: vp.width, height: vp.height },
                    isMobile: vp.isMobile,
                    hasTouch: vp.hasTouch,
                    reducedMotion: 'reduce',
                };
                if (authType === 'user') ctxOpts.storageState = path.join(AUTH_DIR, 'user.json');
                if (authType === 'admin') ctxOpts.storageState = path.join(AUTH_DIR, 'admin.json');

                const ctx = await browser.newContext(ctxOpts);
                const page = await ctx.newPage();

                for (const job of authJobs) {
                    console.log(`  [${vp.name}] ${job.prefix} (${job.url})`);
                    const consoleErrors = [];
                    const excludedConsolePermissionsPolicy = [];
                    const failedRequests = [];

                    const onConsole = (msg) => {
                        if (msg.type() === 'error') {
                            const txt = msg.text();
                            if (job.prefix === '21-admin-scanner' && /permissions policy.*camera/i.test(txt)) {
                                excludedConsolePermissionsPolicy.push(txt);
                                return;
                            }
                            consoleErrors.push(txt);
                        }
                    };
                    const onPageError = (err) => consoleErrors.push(err.message);
                    const onReqFailed = (req) => failedRequests.push({ url: req.url(), reason: req.failure()?.errorText || 'failed' });
                    const onResponse = (res) => {
                        if (res.status() >= 400 && !res.url().includes('/login')) {
                            failedRequests.push({ url: res.url(), reason: `HTTP ${res.status()}` });
                        }
                    };

                    page.on('console', onConsole);
                    page.on('pageerror', onPageError);
                    page.on('requestfailed', onReqFailed);
                    page.on('response', onResponse);

                    const resp = await page.goto(`${BASE_URL}${job.url}`, { waitUntil: 'load', timeout: 15000 });
                    const httpStatus = resp ? resp.status() : 0;
                    await preparePage(page, false);
                    if (job.beforeCapture) {
                        await job.beforeCapture(page);
                        await preparePage(page, false);
                    }

                    const redirectCheck = checkRedirect(job.url, page.url(), Boolean(job.allowRedirect));
                    if (redirectCheck.redirected) {
                        console.log(`  [${vp.name}] TERALIHKAN ${job.prefix}: ${redirectCheck.expectedPath} -> ${redirectCheck.finalPath}`);
                        page.off('console', onConsole);
                        page.off('pageerror', onPageError);
                        page.off('requestfailed', onReqFailed);
                        page.off('response', onResponse);
                        results.push({
                            prefix: job.prefix,
                            name: job.name,
                            url: job.url,
                            role: job.role,
                            state: job.state,
                            viewport: vp.name,
                            httpStatus,
                            redirected: true,
                            expectedPath: redirectCheck.expectedPath,
                            finalPath: redirectCheck.finalPath,
                            consoleErrors: [],
                            excludedConsolePermissionsPolicyCount: 0,
                            failedRequests: [],
                            dom: null,
                            axe: null,
                        });
                        continue;
                    }

                    const dom = await runDomAudit(page, vp.isMobile);

                    // Axe-core audit
                    const axeRules = ['color-contrast', 'image-alt', 'label', 'button-name', 'link-name', 'heading-order'];
                    const axeRes = await new AxeBuilder({ page }).withRules(axeRules).analyze();
                    const contrastViol = axeRes.violations.find((v) => v.id === 'color-contrast');
                    const otherViols = axeRes.violations.filter((v) => v.id !== 'color-contrast');

                    const axe = {
                        colorContrastCount: contrastViol ? contrastViol.nodes.length : 0,
                        colorContrastAll: contrastViol
                            ? contrastViol.nodes.map((n) => {
                                const d = n.any?.[0]?.data || {};
                                return {
                                    selector: (n.target || []).join(' '),
                                    fg: d.fgColor || '?',
                                    bg: d.bgColor || '?',
                                    ratio: d.contrastRatio ? Number(d.contrastRatio).toFixed(2) : '?',
                                    summary: (n.failureSummary || '').replace(/\s+/g, ' ').slice(0, 90),
                                };
                            })
                            : [],
                        colorContrastTop: contrastViol
                            ? contrastViol.nodes.slice(0, 5).map((n) => ({
                                selector: (n.target || []).join(' '),
                                summary: (n.failureSummary || '').replace(/\s+/g, ' ').slice(0, 90),
                            }))
                            : [],
                        otherCount: otherViols.reduce((sum, v) => sum + v.nodes.length, 0),
                        otherByRule: Object.fromEntries(otherViols.map((v) => [v.id, v.nodes.length])),
                        otherByRuleSamples: Object.fromEntries(
                            otherViols.map((v) => [v.id, v.nodes.slice(0, 3).map((n) => (n.target || []).join(' '))])
                        ),
                        otherTop: otherViols.flatMap((v) =>
                            v.nodes.slice(0, 2).map((n) => ({
                                id: v.id,
                                selector: (n.target || []).join(' '),
                            }))
                        ).slice(0, 5),
                    };

                    page.off('console', onConsole);
                    page.off('pageerror', onPageError);
                    page.off('requestfailed', onReqFailed);
                    page.off('response', onResponse);

                    results.push({
                        prefix: job.prefix,
                        name: job.name,
                        url: job.url,
                        role: job.role,
                        state: job.state,
                        viewport: vp.name,
                        httpStatus,
                        redirected: false,
                        expectedPath: redirectCheck.expectedPath,
                        finalPath: redirectCheck.finalPath,
                        consoleErrors,
                        excludedConsolePermissionsPolicyCount: excludedConsolePermissionsPolicy.length,
                        failedRequests,
                        dom,
                        axe,
                    });
                }

                await ctx.close();
            }
        }

        fs.writeFileSync(REPORT_JSON, JSON.stringify({ generatedAt: new Date().toISOString(), results }, null, 2), 'utf8');

        const baselineExists = fs.existsSync(BASELINE_JSON);
        const baselineData = baselineExists ? JSON.parse(fs.readFileSync(BASELINE_JSON, 'utf8')).results : null;
        const isNewBaseline = !baselineExists || args.updateBaseline;

        if (isNewBaseline) {
            fs.writeFileSync(BASELINE_JSON, JSON.stringify({ generatedAt: new Date().toISOString(), results }, null, 2), 'utf8');
        }

        const reportMd = generateReportMarkdown(results, baselineData, !baselineExists);
        fs.writeFileSync(REPORT_MD, reportMd, 'utf8');
        console.log(`\nAudit selesai! Output: audit/report.json, audit/REPORT.md (${reportMd.split('\n').length} baris)${isNewBaseline ? ', audit/baseline.json (updated)' : ''}`);
    } finally {
        await browser.close();
        if (serverProc) serverProc.kill();
    }
}

run().catch((err) => {
    console.error(err);
    process.exit(1);
});
