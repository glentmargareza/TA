import { chromium } from 'playwright';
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
const STRUCTURE_JSON = path.join(AUDIT_DIR, 'structure.json');
const STRUCTURE_BASELINE_JSON = path.join(AUDIT_DIR, 'structure-baseline.json');
const STRUCTURE_MD = path.join(AUDIT_DIR, 'STRUCTURE.md');

async function runStructureAudit(page, isMobile, prefix = '') {
    // Scroll to bottom first? No, measure initial viewport first, then scroll to bottom for sticky overlap check.
    const data = await page.evaluate(({ isMobileView, pagePrefix }) => {
        function getSelector(el) {
            if (!el || el.nodeType !== 1) return '';
            if (el.id) return `#${el.id}`;
            const tag = el.tagName.toLowerCase();
            const cls = typeof el.className === 'string'
                ? el.className.trim().split(/\s+/).filter((c) => c && !c.includes(':')).slice(0, 2).join('.')
                : '';
            return cls ? `${tag}.${cls}` : tag;
        }

        function isIgnoredDecorative(el) {
            if (!el || el.nodeType !== 1) return true;
            if (el.tagName === 'IMG' || el.tagName === 'SVG') return true;
            if (el.closest('[aria-hidden="true"]')) return true;
            const st = window.getComputedStyle(el);
            if (st.pointerEvents === 'none' && el.closest('.pointer-events-none')) return true;
            return false;
        }

        function isVisible(el) {
            if (!el || el.nodeType !== 1) return false;
            const st = window.getComputedStyle(el);
            if (st.display === 'none' || st.visibility === 'hidden' || parseFloat(st.opacity) === 0) return false;
            const r = el.getBoundingClientRect();
            return r.width > 0 && r.height > 0;
        }

        function parseRgba(str) {
            if (!str || str === 'transparent') return { r: 0, g: 0, b: 0, a: 0 };
            const m = str.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?\)$/i);
            if (!m) return null;
            return { r: +m[1], g: +m[2], b: +m[3], a: m[4] !== undefined ? +m[4] : 1 };
        }

        function isTransparentBg(str) {
            const c = parseRgba(str);
            return !c || c.a < 0.05;
        }

        function getEffectiveBg(el) {
            let cur = el;
            while (cur && cur.nodeType === 1) {
                const bg = window.getComputedStyle(cur).backgroundColor;
                if (!isTransparentBg(bg)) return bg;
                cur = cur.parentElement;
            }
            return 'rgb(255, 255, 255)';
        }

        function maxRadiusPx(st, rect) {
            const vals = [st.borderTopLeftRadius, st.borderTopRightRadius, st.borderBottomRightRadius, st.borderBottomLeftRadius]
                .map((v) => {
                    if (!v) return 0;
                    if (v.endsWith('%')) return (parseFloat(v) / 100) * Math.min(rect.width, rect.height);
                    return parseFloat(v) || 0;
                });
            return Math.max(...vals);
        }

        const allVisible = Array.from(document.querySelectorAll('body *')).filter((el) => isVisible(el));

        // 1. Kartu bersarang
        function isCard(el) {
            if (isIgnoredDecorative(el)) return false;
            if (['BUTTON', 'A', 'INPUT', 'SELECT', 'TEXTAREA', 'LABEL', 'SPAN'].includes(el.tagName)) return false;
            const rect = el.getBoundingClientRect();
            if (rect.width < 80 || rect.height < 48) return false;
            const st = window.getComputedStyle(el);
            const rad = maxRadiusPx(st, rect);
            if (rad < 12) return false;
            const hasBorder = ['Top', 'Right', 'Bottom', 'Left'].some((side) => {
                const bw = parseFloat(st[`border${side}Width`]) || 0;
                const bc = st[`border${side}Color`];
                return bw > 0 && !isTransparentBg(bc);
            });
            const hasShadow = st.boxShadow && st.boxShadow !== 'none';
            const ownBg = st.backgroundColor;
            const parentBg = el.parentElement ? getEffectiveBg(el.parentElement) : 'rgb(255, 255, 255)';
            const diffBg = !isTransparentBg(ownBg) && ownBg !== parentBg;
            return hasBorder || hasShadow || diffBg;
        }

        const cards = allVisible.filter(isCard);
        const cardSet = new Set(cards);
        let maxCardDepth = 0;
        const nestedCardsOver2 = [];
        for (const c of cards) {
            const chain = [getSelector(c)];
            let p = c.parentElement;
            while (p) {
                if (cardSet.has(p)) chain.unshift(getSelector(p));
                p = p.parentElement;
            }
            if (chain.length > maxCardDepth) maxCardDepth = chain.length;
            if (chain.length > 2) {
                nestedCardsOver2.push({
                    depth: chain.length,
                    selector: getSelector(c),
                    chain: chain.join(' > '),
                });
            }
        }

        // 2. Tombol primer (wukirsari-primary rgb(30,63,32) / sunrise.gold rgb(245,158,11))
        const primaryColors = new Set(['rgb(30, 63, 32)', 'rgb(245, 158, 11)']);
        const primaryMainInitial = [];
        const primaryMainAll = [];
        const primaryNavAll = [];
        for (const el of document.querySelectorAll('button, a, [role="button"], input[type="submit"]')) {
            if (!isVisible(el) || isIgnoredDecorative(el)) continue;
            const bg = window.getComputedStyle(el).backgroundColor;
            if (!primaryColors.has(bg)) continue;
            const r = el.getBoundingClientRect();
            const inNavOrSidebar = Boolean(el.closest('header, nav, aside'));
            const item = { selector: getSelector(el), text: (el.innerText || el.value || '').trim().slice(0, 30) };
            if (inNavOrSidebar) {
                primaryNavAll.push(item);
            } else {
                primaryMainAll.push(item);
                if (r.top < 900 && r.bottom > 0) primaryMainInitial.push(item);
            }
        }

        // 3. Kesejajaran container
        const maxWidthSet = new Set();
        for (const el of document.querySelectorAll('main, header, nav, section, div')) {
            if (!isVisible(el)) continue;
            const mw = window.getComputedStyle(el).maxWidth;
            if (mw && mw !== 'none' && mw !== '100%') maxWidthSet.add(mw);
        }
        const alignmentIssues = [];
        if (!isMobileView) {
            const navContainer = document.querySelector('header .max-w-7xl, nav .max-w-7xl, header > div, nav > div');
            const mainEl = document.querySelector('main');
            const hasSidebar = Boolean(document.querySelector('aside'));
            if (navContainer && mainEl && !hasSidebar && isVisible(navContainer) && isVisible(mainEl)) {
                const nr = navContainer.getBoundingClientRect();
                const mainContainer = mainEl.querySelector('.max-w-7xl, .max-w-6xl, .max-w-5xl, .max-w-4xl, .max-w-3xl') || mainEl;
                const mr = mainContainer.getBoundingClientRect();
                const leftDiff = Math.abs(mr.left - nr.left);
                const widthDiff = Math.abs(mr.width - nr.width);
                if (leftDiff > 4 || widthDiff > 4) {
                    alignmentIssues.push({
                        selector: getSelector(mainContainer),
                        leftDiff: Math.round(leftDiff),
                        widthDiff: Math.round(widthDiff),
                    });
                }
            }
        }

        // 4. Konsistensi tombol (chip/tab dihitung terpisah, maks 2 gaya; tombol utama maks 4 varian)
        const btnVariantMap = new Map();
        const chipTabMap = new Map();
        for (const el of document.querySelectorAll('button, [role="button"], [role="tab"], a')) {
            if (!isVisible(el) || isIgnoredDecorative(el)) continue;
            const st = window.getComputedStyle(el);
            const r = el.getBoundingClientRect();
            const role = el.getAttribute('role') || '';
            if (role === 'radio' || role === 'gridcell') continue;
            const cls = typeof el.className === 'string' ? el.className : '';
            const isChipOrTab = role === 'tab'
                || el.hasAttribute('aria-selected')
                || /\bchip-tab\b/.test(cls)
                || Boolean(el.closest('[role="tablist"]'))
                || Boolean(el.id && /^btn(Chart|Metric)/.test(el.id));
            const isBtnLike = el.tagName === 'BUTTON' || role === 'button' || isChipOrTab
                || (!isTransparentBg(st.backgroundColor))
                || (parseFloat(st.borderTopWidth) > 0 && !isTransparentBg(st.borderTopColor))
                || /\bpx-\d/.test(cls);
            if (!isBtnLike) continue;
            const elemType = isChipOrTab ? (role === 'tab' ? 'role=tab' : 'chip/tab') : el.tagName.toLowerCase();
            if (isChipOrTab) {
                const cKey = `${Math.round(r.height)}px|${Math.round(maxRadiusPx(st, r))}px|${st.fontSize}|${st.fontWeight}|${st.backgroundColor}`;
                const cur = chipTabMap.get(cKey) || { key: `${Math.round(r.height)}px|${Math.round(maxRadiusPx(st, r))}px|${st.fontSize}|${st.fontWeight}`, count: 0, types: [], sample: getSelector(el) };
                cur.count++;
                if (!cur.types.includes(elemType)) cur.types.push(elemType);
                chipTabMap.set(cKey, cur);
                continue;
            }
            const key = `${Math.round(r.height)}px|${Math.round(maxRadiusPx(st, r))}px|${st.fontSize}|${st.fontWeight}`;
            const cur = btnVariantMap.get(key) || { key, count: 0, types: [], sample: getSelector(el) };
            cur.count++;
            if (!cur.types.includes(elemType)) cur.types.push(elemType);
            btnVariantMap.set(key, cur);
        }
        const btnVariants = Array.from(btnVariantMap.values()).sort((a, b) => b.count - a.count);
        const chipTabVariants = Array.from(chipTabMap.values()).sort((a, b) => b.count - a.count);
        const rareBtnVariants = btnVariants.length > 4 ? btnVariants.filter((v) => v.count <= 2) : [];

        // 5. Skala radius (lg=8, xl=12, 2xl=16, 3xl=24, pill/full>=999 or 50%, none=0)
        // Pengecualian: elemen dekoratif tanpa teks (progress bar, divider, scrollbar) <= 10px.
        const allowedRadii = [0, 8, 12, 16, 24];
        const radiusUsed = new Set();
        const nonScaleRadii = new Map();
        for (const el of allVisible) {
            if (isIgnoredDecorative(el)) continue;
            if (el.tagName === 'INPUT' && (el.type === 'checkbox' || el.type === 'radio')) continue;
            const st = window.getComputedStyle(el);
            const r = el.getBoundingClientRect();
            const hasText = (el.textContent || '').trim().length > 0;
            if (!hasText && (r.height <= 10 || r.width <= 10)) continue;
            const rad = Math.round(maxRadiusPx(st, r));
            if (rad === 0) continue;
            const isCircleOrPill = rad >= Math.min(r.width, r.height) / 2 - 1 || rad >= 999;
            const label = isCircleOrPill ? 'pill/full' : `${rad}px`;
            radiusUsed.add(label);
            const inScale = isCircleOrPill || allowedRadii.some((a) => Math.abs(rad - a) <= 1);
            if (!inScale) {
                const cur = nonScaleRadii.get(label) || { radius: label, count: 0, sample: getSelector(el) };
                cur.count++;
                nonScaleRadii.set(label, cur);
            }
        }

        // 6. Tabel dan daftar
        const tableIssues = [];
        for (const tbl of document.querySelectorAll('table')) {
            if (!isVisible(tbl)) continue;
            const rows = Array.from(tbl.querySelectorAll('tbody tr')).filter(isVisible);
            if (rows.length < 2) continue;

            // (a) X position of n-th button/link/slot per column
            const colBtnPositions = new Map();
            for (const tr of rows) {
                const cells = Array.from(tr.children);
                cells.forEach((td, colIdx) => {
                    const group = td.querySelector(':scope > div.inline-flex');
                    if (group && group.children.length > 0) {
                        Array.from(group.children).forEach((slotEl, slotIdx) => {
                            const btn = slotEl.matches('button, a') ? slotEl : slotEl.querySelector('button, a');
                            if (!btn || !isVisible(btn)) return;
                            const k = `${colIdx}:${slotIdx}`;
                            const arr = colBtnPositions.get(k) || [];
                            arr.push(Math.round(btn.getBoundingClientRect().left));
                            colBtnPositions.set(k, arr);
                        });
                        return;
                    }
                    const btns = Array.from(td.querySelectorAll('button, a')).filter(isVisible);
                    if (!btns.length) return;
                    btns.forEach((b, bi) => {
                        const k = `${colIdx}:${bi}`;
                        const arr = colBtnPositions.get(k) || [];
                        arr.push(Math.round(b.getBoundingClientRect().left));
                        colBtnPositions.set(k, arr);
                    });
                });
            }
            for (const [k, xs] of colBtnPositions.entries()) {
                if (xs.length < 2) continue;
                const diff = Math.max(...xs) - Math.min(...xs);
                if (diff > 2) {
                    tableIssues.push({ type: 'icon-align', selector: `${getSelector(tbl)} col[${k}]`, detail: `simpangan ${diff}px` });
                }
            }

            // (b) Row height > 20% from median
            const heights = rows.map((tr) => tr.getBoundingClientRect().height).sort((a, b) => a - b);
            const medH = heights[Math.floor(heights.length / 2)];
            if (medH > 0) {
                for (const tr of rows) {
                    const h = tr.getBoundingClientRect().height;
                    if (Math.abs(h - medH) / medH > 0.2) {
                        tableIssues.push({ type: 'row-height', selector: getSelector(tr), detail: `${Math.round(h)}px vs median ${Math.round(medH)}px` });
                    }
                }
            }

            // (c) Clipped cell text without ellipsis
            for (const cell of tbl.querySelectorAll('th, td')) {
                if (!isVisible(cell)) continue;
                const st = window.getComputedStyle(cell);
                if (cell.scrollWidth > cell.clientWidth + 2 && st.textOverflow !== 'ellipsis') {
                    tableIssues.push({ type: 'cell-clip', selector: getSelector(cell), detail: `${cell.scrollWidth}px > ${cell.clientWidth}px` });
                }
            }
        }

        // 7. Item navigasi (sidebar/navbar)
        const navIssues = [];
        for (const container of document.querySelectorAll('aside, header nav')) {
            if (!isVisible(container)) continue;
            const items = Array.from(container.querySelectorAll('a, button')).filter((el) => isVisible(el) && !isIgnoredDecorative(el) && (el.innerText || '').trim().length > 0);
            if (items.length < 2) continue;
            const hs = items.map((el) => Math.round(el.getBoundingClientRect().height)).sort((a, b) => a - b);
            const med = hs[Math.floor(hs.length / 2)];
            for (const el of items) {
                const r = el.getBoundingClientRect();
                const st = window.getComputedStyle(el);
                const lh = parseFloat(st.lineHeight) || (parseFloat(st.fontSize) * 1.4);
                const textWrap = el.scrollHeight > lh * 1.8 && r.height > med + 4;
                if (Math.abs(Math.round(r.height) - med) > 4 || textWrap) {
                    navIssues.push({ selector: getSelector(el), detail: `${Math.round(r.height)}px vs median ${med}px ("${el.innerText.trim().slice(0, 25)}")` });
                }
            }
        }

        // 8. Pemisah menggantung
        const danglingSeps = [];
        const sepChars = new Set(['•', '·', '|', '/']);
        for (const el of allVisible) {
            if (el.children.length > 0) continue;
            const txt = (el.textContent || '').trim();
            if (!sepChars.has(txt)) continue;
            const parent = el.parentElement;
            if (!parent) continue;
            const siblings = Array.from(parent.children);
            const visSiblings = siblings.filter(isVisible);
            const idx = visSiblings.indexOf(el);
            const prevEmpty = idx > 0 && !(visSiblings[idx - 1].textContent || '').trim();
            const nextEmpty = idx >= 0 && idx < visSiblings.length - 1 && !(visSiblings[idx + 1].textContent || '').trim();
            if (idx === 0 || idx === visSiblings.length - 1 || prevEmpty || nextEmpty) {
                danglingSeps.push({ selector: getSelector(el), char: txt });
            }
        }

        // 9. Bahaya salah klik (danger icon button < 12px from another action button)
        const dangerPairs = [];
        const actionBtns = Array.from(document.querySelectorAll('button, a, [role="button"]')).filter((el) => isVisible(el) && !isIgnoredDecorative(el));
        const isDangerBtn = (el) => {
            const cls = typeof el.className === 'string' ? el.className : '';
            const title = (el.getAttribute('title') || el.getAttribute('aria-label') || '').toLowerCase();
            return /\b(bg-rose|text-rose|bg-red|text-red)\b/.test(cls) || title.includes('hapus') || title.includes('batalkan');
        };
        for (let i = 0; i < actionBtns.length; i++) {
            const a = actionBtns[i];
            if (!isDangerBtn(a)) continue;
            const ar = a.getBoundingClientRect();
            for (let j = 0; j < actionBtns.length; j++) {
                if (i === j) continue;
                const b = actionBtns[j];
                if (a.closest('.fixed.inset-0') !== b.closest('.fixed.inset-0')) continue;
                if (a.contains(b) || b.contains(a)) continue;
                const br = b.getBoundingClientRect();
                if (Math.abs(ar.top - br.top) > Math.max(ar.height, br.height)) continue;
                const dx = Math.max(0, br.left - ar.right, ar.left - br.right);
                const dy = Math.max(0, br.top - ar.bottom, ar.top - br.bottom);
                const dist = Math.round(Math.hypot(dx, dy));
                if (dist < 12) {
                    dangerPairs.push({ pair: `${getSelector(a)} <-> ${getSelector(b)}`, dist });
                    break;
                }
            }
        }

        // 10. Grid yatim
        const orphanGrids = [];
        for (const el of allVisible) {
            if (isIgnoredDecorative(el)) continue;
            const st = window.getComputedStyle(el);
            const children = Array.from(el.children).filter(isVisible);
            if (children.length < 3) continue;
            if (st.display === 'grid') {
                const cols = st.gridTemplateColumns.trim().split(/\s+/).filter((t) => t && t !== '0px').length;
                if (cols >= 2 && children.length > cols && children.length % cols !== 0) {
                    const lastCount = children.length % cols;
                    // Check if last row items span full width or container is centered
                    const lastItem = children[children.length - 1];
                    const spansFull = lastItem.getBoundingClientRect().width > el.getBoundingClientRect().width * 0.7;
                    if (!spansFull && st.justifyContent !== 'center') {
                        orphanGrids.push({ selector: getSelector(el), items: children.length, cols, lastRow: lastCount });
                    }
                }
            }
        }

        // 11. Hierarki heading sizes
        const headingSizes = {};
        for (const tag of ['h1', 'h2', 'h3']) {
            const els = Array.from(document.querySelectorAll(tag)).filter(isVisible);
            if (els.length) headingSizes[tag] = [...new Set(els.map((e) => window.getComputedStyle(e).fontSize))];
        }

        // 12. Elemen sticky/fixed (>15% viewport height)
        const stickyLarge = [];
        for (const el of allVisible) {
            if (isIgnoredDecorative(el)) continue;
            const st = window.getComputedStyle(el);
            if (st.position !== 'fixed' && st.position !== 'sticky') continue;
            const r = el.getBoundingClientRect();
            if (r.height > window.innerHeight * 0.15 && r.width > window.innerWidth * 0.5) {
                stickyLarge.push({ selector: getSelector(el), heightPct: Math.round((r.height / window.innerHeight) * 100) });
            }
        }

        function inChrome(el) {
            return Boolean(el.closest('header, footer, nav, aside'));
        }

        // 13. Konten duplikat (heading identik & pasangan label-nominal identik)
        // Pengecualian: heading di dalam daftar berulang (.notification-title atau item daftar dengan induk list yang sama)
        function getRepeatingListContext(h) {
            if (h.classList.contains('notification-title') || h.closest('.notification-title')) {
                return { excludedByNotifTitle: true, listParent: null, listItem: null };
            }
            let cur = h;
            while (cur && cur.parentElement && cur.parentElement !== document.body) {
                const parent = cur.parentElement;
                const pTag = parent.tagName;
                const pCls = typeof parent.className === 'string' ? parent.className : '';
                const isExplicitList = ['UL', 'OL', 'TBODY'].includes(pTag)
                    || parent.getAttribute('role') === 'list'
                    || /\b(divide-y|list-items|notification-list)\b/.test(pCls);
                const isItem = cur.matches('li, tr, [role="listitem"], article') || (isExplicitList && parent.children.length >= 2);
                if (isExplicitList && isItem) {
                    return { excludedByNotifTitle: false, listParent: parent, listItem: cur };
                }
                if (parent.children.length >= 2) {
                    const sameTagCount = Array.from(parent.children).filter((ch) => ch.tagName === cur.tagName).length;
                    if (sameTagCount >= 2 && cur.matches('li, tr, article, [role="listitem"], div.border, div.rounded-xl, div.rounded-2xl, div.rounded-3xl')) {
                        return { excludedByNotifTitle: false, listParent: parent, listItem: cur };
                    }
                }
                cur = parent;
            }
            return null;
        }
        const headingDupes = [];
        const headingMap = new Map();
        const headingRawMap = new Map();
        for (const h of document.querySelectorAll('h1, h2, h3, h4, h5, h6')) {
            if (!isVisible(h) || inChrome(h) || isIgnoredDecorative(h)) continue;
            const t = (h.innerText || '').trim().replace(/\s+/g, ' ');
            if (!t) continue;
            const sel = getSelector(h);
            if (!headingRawMap.has(t)) headingRawMap.set(t, []);
            headingRawMap.get(t).push({ sel, listCtx: getRepeatingListContext(h) });
        }
        let check13ExcludedCount = 0;
        for (const [text, entries] of headingRawMap.entries()) {
            const nonNotif = entries.filter((e) => !(e.listCtx && e.listCtx.excludedByNotifTitle));
            const notifCount = entries.length - nonNotif.length;
            if (notifCount > 1) check13ExcludedCount += notifCount;

            // Kelompokkan entri berulang berdasarkan induk list yang sama (minimal 2 item berbeda di induk yang sama)
            const byListParent = new Map();
            const keptSelectors = [];
            let repeatingExcludedInText = 0;
            for (const e of nonNotif) {
                if (e.listCtx && e.listCtx.listParent) {
                    if (!byListParent.has(e.listCtx.listParent)) byListParent.set(e.listCtx.listParent, []);
                    byListParent.get(e.listCtx.listParent).push(e);
                } else {
                    keptSelectors.push(e.sel);
                }
            }
            for (const [, listEntries] of byListParent.entries()) {
                const distinctItems = new Set(listEntries.map((x) => x.listCtx.listItem));
                if (listEntries.length >= 2 && distinctItems.size >= 2) {
                    repeatingExcludedInText += listEntries.length;
                } else {
                    for (const x of listEntries) keptSelectors.push(x.sel);
                }
            }
            if (repeatingExcludedInText > 0 && nonNotif.length > 1) {
                check13ExcludedCount += repeatingExcludedInText;
            }
            if (keptSelectors.length > 1) {
                headingDupes.push({ text, count: keptSelectors.length, selectors: keptSelectors.slice(0, 5) });
            }
        }

        const pairDupes = [];
        const pairGlobalCounts = new Map();
        const pairByCard = new Map();
        const cardIds = new WeakMap();
        let nextCardId = 1;
        function getCardContainerId(el) {
            const card = el.closest('li, tr, article, [role="listitem"], .rounded-xl, .rounded-2xl, .rounded-3xl') || document.body;
            if (!cardIds.has(card)) cardIds.set(card, nextCardId++);
            return cardIds.get(card);
        }
        for (const el of allVisible) {
            if (inChrome(el) || isIgnoredDecorative(el)) continue;
            const st = window.getComputedStyle(el);
            if (st.display !== 'flex' && st.display !== 'inline-flex') continue;
            const kids = Array.from(el.children).filter(isVisible);
            if (kids.length < 2) continue;
            const valueKid = kids.find((k) => /Rp\s*\d/.test((k.innerText || '')));
            if (!valueKid) continue;
            const labelKid = kids.find((k) => k !== valueKid && (k.innerText || '').trim().length > 0 && !/Rp\s*\d/.test((k.innerText || '')));
            if (!labelKid) continue;
            const labelText = (labelKid.innerText || '').trim().replace(/\s+/g, ' ');
            const valueText = (valueKid.innerText || '').trim().replace(/\s+/g, ' ');
            const pair = `${labelText} = ${valueText}`;
            pairGlobalCounts.set(pair, (pairGlobalCounts.get(pair) || 0) + 1);
            const scopedKey = `${getCardContainerId(el)}::${pair}`;
            if (!pairByCard.has(scopedKey)) pairByCard.set(scopedKey, { pair, selectors: [] });
            pairByCard.get(scopedKey).selectors.push(getSelector(el));
        }
        let check13CrossCardExcluded = 0;
        for (const [pair, total] of pairGlobalCounts.entries()) {
            if (total <= 1) continue;
            let intraDupes = 0;
            for (const entry of pairByCard.values()) {
                if (entry.pair === pair && entry.selectors.length > 1) {
                    intraDupes += entry.selectors.length;
                }
            }
            if (intraDupes === 0) check13CrossCardExcluded += total;
        }
        check13ExcludedCount += check13CrossCardExcluded;
        for (const entry of pairByCard.values()) {
            if (entry.selectors.length > 1) {
                pairDupes.push({ pair: entry.pair, count: entry.selectors.length, selectors: entry.selectors.slice(0, 5) });
            }
        }

        // 14. Nominal/label membungkus (ukur baris teks sebenarnya via Range.getClientRects(), kecualikan heading uppercase < 13px)
        const nominalWraps = [];
        let check14ExcludedSmallHeading = 0;
        let check14ExcludedSingleLineRange = 0;
        function innerTextHeight(el) {
            const cs = window.getComputedStyle(el);
            return el.getBoundingClientRect().height
                - (parseFloat(cs.paddingTop) || 0) - (parseFloat(cs.paddingBottom) || 0)
                - (parseFloat(cs.borderTopWidth) || 0) - (parseFloat(cs.borderBottomWidth) || 0);
        }
        function countRenderedTextLines(el) {
            const range = document.createRange();
            const rects = [];
            const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
            let node;
            while ((node = walker.nextNode())) {
                if (!node.nodeValue || !node.nodeValue.trim()) continue;
                range.selectNodeContents(node);
                for (const rc of range.getClientRects()) {
                    if (rc.width > 0 && rc.height > 0) rects.push(rc);
                }
            }
            if (!rects.length) return 0;
            const lineCys = [];
            for (const rc of rects) {
                const cy = (rc.top + rc.bottom) / 2;
                if (!lineCys.some((y) => Math.abs(y - cy) <= Math.max(4, rc.height * 0.45))) {
                    lineCys.push(cy);
                }
            }
            return lineCys.length;
        }
        function countRectLines(rects) {
            if (!rects.length) return 0;
            const lineCys = [];
            for (const rc of rects) {
                const cy = (rc.top + rc.bottom) / 2;
                if (!lineCys.some((y) => Math.abs(y - cy) <= Math.max(4, rc.height * 0.45))) {
                    lineCys.push(cy);
                }
            }
            return lineCys.length;
        }
        function maxNominalTokenLines(el) {
            const range = document.createRange();
            const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
            const tokenRe = /Rp\s*[\d.,]+/g;
            let maxLines = 0;
            let node;
            while ((node = walker.nextNode())) {
                const val = node.nodeValue || '';
                tokenRe.lastIndex = 0;
                let m;
                while ((m = tokenRe.exec(val)) !== null) {
                    range.setStart(node, m.index);
                    range.setEnd(node, m.index + m[0].length);
                    const rects = Array.from(range.getClientRects()).filter((rc) => rc.width > 0 && rc.height > 0);
                    const lines = countRectLines(rects);
                    if (lines > maxLines) maxLines = lines;
                }
            }
            return maxLines;
        }
        for (const el of allVisible) {
            if (inChrome(el) || isIgnoredDecorative(el)) continue;
            if (el.children.length > 0) continue;
            const txt = (el.innerText || '').trim();
            if (!txt) continue;
            const cs = window.getComputedStyle(el);
            const fontSize = parseFloat(cs.fontSize) || 14;
            const lh = parseFloat(cs.lineHeight) || (fontSize * 1.4);
            const innerH = innerTextHeight(el);
            const actualLines = countRenderedTextLines(el);
            if (/Rp\s*\d/.test(txt)) {
                const tokenLines = maxNominalTokenLines(el);
                if (tokenLines > 1) {
                    nominalWraps.push({ type: 'nominal', selector: getSelector(el), text: txt.slice(0, 50), lines: tokenLines });
                } else if (actualLines > 1 || innerH > lh * 1.5) {
                    check14ExcludedSingleLineRange++;
                }
            }
            const isUpper = cs.textTransform === 'uppercase' || /(^|\s)uppercase(\s|$)/.test(typeof el.className === 'string' ? el.className : '');
            if (!isUpper) continue;
            const parent = el.parentElement;
            if (!parent) continue;
            const pst = window.getComputedStyle(parent);
            if (pst.display !== 'flex' && pst.display !== 'inline-flex') continue;
            const isSmallHeading = /^H[1-6]$/.test(el.tagName) && fontSize < 13;
            if (isSmallHeading) {
                if (actualLines > 1 || innerH > lh * 1.5) check14ExcludedSmallHeading++;
                continue;
            }
            if (actualLines > 1) {
                nominalWraps.push({ type: 'uppercase', selector: getSelector(el), text: txt.slice(0, 50), lines: actualLines });
            } else if (innerH > lh * 1.5) {
                check14ExcludedSingleLineRange++;
            }
        }

        // 15. Tumpang tindih elemen teks (daun teks), bukan leluhur-turunan
        // Pengecualian: pasangan terpisah lapisan fixed/sticky non-leluhur; dan pada modal terbuka (18/19/20) hanya bandingkan di dalam modal.
        let openModalScope = null;
        if (/^(18|19|20)-/.test(pagePrefix)) {
            const modalCandidates = Array.from(document.querySelectorAll('#modalBookingDetail, #modalAssignDriver, #globalCustomConfirmModal, [role="dialog"][aria-modal="true"], .fixed.inset-0')).filter((m) => {
                if (!isVisible(m)) return false;
                if (m.id === 'adminSidebarBackdrop') return false;
                return (m.innerText || '').trim().length > 0;
            });
            if (modalCandidates.length) {
                openModalScope = modalCandidates[modalCandidates.length - 1];
            }
        }
        function getFixedOrStickyAncestors(el, stopAt) {
            const list = [];
            let cur = el;
            while (cur && cur !== document.documentElement && cur !== stopAt) {
                const pos = window.getComputedStyle(cur).position;
                if (pos === 'fixed' || pos === 'sticky') list.push(cur);
                cur = cur.parentElement;
            }
            return list;
        }
        const textLeaves = allVisible.filter((el) => {
            if (el.children.length > 0) return false;
            if (inChrome(el) || isIgnoredDecorative(el)) return false;
            if (['SCRIPT', 'STYLE', 'OPTION'].includes(el.tagName)) return false;
            return (el.innerText || el.textContent || '').trim().length > 0;
        });
        const overlaps = [];
        let check15ExcludedModal = 0;
        let check15ExcludedFixedSticky = 0;
        for (let i = 0; i < textLeaves.length; i++) {
            const a = textLeaves[i];
            const ar = a.getBoundingClientRect();
            if (ar.width <= 0 || ar.height <= 0) continue;
            const aFixedAnc = getFixedOrStickyAncestors(a, openModalScope);
            for (let j = i + 1; j < textLeaves.length; j++) {
                const b = textLeaves[j];
                if (a.contains(b) || b.contains(a)) continue;
                const br = b.getBoundingClientRect();
                if (br.width <= 0 || br.height <= 0) continue;
                const iw = Math.min(ar.right, br.right) - Math.max(ar.left, br.left);
                const ih = Math.min(ar.bottom, br.bottom) - Math.max(ar.top, br.top);
                if (iw > 4 && ih > 4) {
                    if (openModalScope && (!openModalScope.contains(a) || !openModalScope.contains(b))) {
                        check15ExcludedModal++;
                        continue;
                    }
                    const bFixedAnc = getFixedOrStickyAncestors(b, openModalScope);
                    if (aFixedAnc.some((anc) => !anc.contains(b)) || bFixedAnc.some((anc) => !anc.contains(a))) {
                        check15ExcludedFixedSticky++;
                        continue;
                    }
                    if (overlaps.length < 20) {
                        overlaps.push({
                            a: getSelector(a),
                            aText: (a.innerText || '').trim().slice(0, 25),
                            b: getSelector(b),
                            bText: (b.innerText || '').trim().slice(0, 25),
                            area: Math.round(iw * ih),
                        });
                    }
                }
            }
        }

        // 19. Mobile overflow-x containers (overflow-x: auto|scroll|hidden with scrollWidth > clientWidth)
        // Mengecualikan wadah berlabel data-scroll="tabs" | "carousel" | "table" serta elemen tersembunyi visual (sr-only, clip-path, off-screen)
        const mobileOverflowContainers = [];
        const dataScrollByType = { tabs: 0, carousel: 0, table: 0 };
        let dataScrollExcludedCount = 0;
        let visuallyHiddenExcludedCount = 0;
        function isVisuallyHidden(el) {
            if (el.classList && el.classList.contains('sr-only')) return true;
            const st = window.getComputedStyle(el);
            if (st.clip === 'rect(0px, 0px, 0px, 0px)' || st.clip === 'rect(0, 0, 0, 0)') return true;
            if (st.clipPath && /inset\((50%|100%)\)/.test(st.clipPath)) return true;
            if (st.position === 'fixed' || st.position === 'absolute') {
                const r = el.getBoundingClientRect();
                if (r.right <= 0 || r.bottom <= 0 || r.left >= window.innerWidth || r.top >= window.innerHeight) {
                    return true;
                }
            }
            return false;
        }
        if (isMobileView) {
            for (const el of allVisible) {
                if (isIgnoredDecorative(el)) continue;
                const st = window.getComputedStyle(el);
                if (!['auto', 'scroll', 'hidden'].includes(st.overflowX)) continue;
                if (el.clientWidth > 0 && el.scrollWidth > el.clientWidth + 2) {
                    if (isVisuallyHidden(el)) {
                        visuallyHiddenExcludedCount++;
                        continue;
                    }
                    const ds = el.getAttribute('data-scroll');
                    if (ds === 'tabs' || ds === 'carousel' || ds === 'table') {
                        dataScrollExcludedCount++;
                        dataScrollByType[ds]++;
                        continue;
                    }
                    const tbl = el.matches('table') ? el : el.querySelector('table');
                    let tableCols = null;
                    if (tbl && isVisible(tbl)) {
                        const ths = tbl.querySelectorAll('thead th').length;
                        tableCols = ths || (tbl.querySelector('tbody tr')?.children.length || 0);
                    }
                    mobileOverflowContainers.push({
                        selector: getSelector(el),
                        overflowX: st.overflowX,
                        scrollWidth: Math.round(el.scrollWidth),
                        clientWidth: Math.round(el.clientWidth),
                        tableCols,
                    });
                }
            }
        }

        // 20. Emoji / simbol piktograf (Extended_Pictographic) pada teks terender
        const emojiTextFindings = [];
        const emojiRe = /\p{Extended_Pictographic}/u;
        for (const el of allVisible) {
            if (isIgnoredDecorative(el)) continue;
            if (el.closest('[data-allow-emoji]')) continue;
            if (el.children.length > 0) continue;
            if (['SCRIPT', 'STYLE', 'OPTION', 'NOSCRIPT'].includes(el.tagName)) continue;
            const txt = (el.innerText || el.textContent || '').trim();
            if (!txt) continue;
            if (emojiRe.test(txt)) {
                emojiTextFindings.push({ selector: getSelector(el), text: txt.slice(0, 60) });
            }
        }

        // 21. Halaman 16 (dashboard) mobile: kontrol tidak boleh melewati tepi viewport
        const dashboardMobileOutOfBounds = [];
        if (isMobileView && pagePrefix === '16-admin-dashboard') {
            for (const el of document.querySelectorAll('button, a, input, select, textarea, [role="button"], [role="tab"]')) {
                if (!isVisible(el) || isIgnoredDecorative(el)) continue;
                if (el.closest('#adminSidebar.-translate-x-full')) continue;
                const r = el.getBoundingClientRect();
                if (r.left < -1 || r.right > window.innerWidth + 1) {
                    dashboardMobileOutOfBounds.push({
                        selector: getSelector(el),
                        left: Math.round(r.left),
                        right: Math.round(r.right),
                        viewportWidth: window.innerWidth,
                    });
                }
            }
        }

        // 22. Admin desktop & wide: tabel tidak boleh terpotong (data-scroll tidak mengecualikan)
        const adminTableClipFindings = [];
        if (!isMobileView && pagePrefix.includes('-admin-')) {
            for (const tbl of document.querySelectorAll('table')) {
                if (!isVisible(tbl) || isIgnoredDecorative(tbl)) continue;
                const container = tbl.closest('[data-scroll="table"], .overflow-x-auto, .overflow-auto, .overflow-x-scroll') || tbl.parentElement;
                if (container && container.clientWidth > 0 && container.scrollWidth > container.clientWidth + 1) {
                    adminTableClipFindings.push({
                        selector: getSelector(container),
                        diffPx: Math.round(container.scrollWidth - container.clientWidth),
                        kind: 'container-overflow',
                    });
                } else if (container && container.clientWidth > 0 && tbl.scrollWidth > container.clientWidth + 1) {
                    adminTableClipFindings.push({
                        selector: getSelector(tbl),
                        diffPx: Math.round(tbl.scrollWidth - container.clientWidth),
                        kind: 'table-overflow',
                    });
                }
                for (const cell of tbl.querySelectorAll('th, td')) {
                    if (!isVisible(cell)) continue;
                    const cst = window.getComputedStyle(cell);
                    if (cst.overflowX === 'hidden' && cst.textOverflow !== 'ellipsis' && cell.clientWidth > 0 && cell.scrollWidth > cell.clientWidth + 2) {
                        adminTableClipFindings.push({
                            selector: getSelector(cell),
                            diffPx: Math.round(cell.scrollWidth - cell.clientWidth),
                            kind: 'cell-clipped',
                        });
                    }
                }
            }
        }

        // 23. Teks UI berbahasa Inggris bawaan Laravel di semua halaman
        const englishUiFindings = [];
        const englishUiRe = /\b(Showing|results|Previous|Next|Go to page|Toggle|Whoops|Server Error)\b/;
        for (const el of allVisible) {
            if (isIgnoredDecorative(el)) continue;
            if (['SCRIPT', 'STYLE', 'OPTION', 'NOSCRIPT'].includes(el.tagName)) continue;
            const aria = (el.getAttribute('aria-label') || '').trim();
            if (aria && englishUiRe.test(aria)) {
                englishUiFindings.push({ selector: getSelector(el), text: `aria-label: ${aria.slice(0, 60)}` });
            }
            if (el.children.length > 0) continue;
            const txt = (el.innerText || el.textContent || '').trim();
            if (!txt) continue;
            if (englishUiRe.test(txt)) {
                englishUiFindings.push({ selector: getSelector(el), text: txt.slice(0, 60) });
            }
        }

        return {
            maxCardDepth,
            nestedCardsOver2: nestedCardsOver2.slice(0, 5),
            nestedCardsCount: nestedCardsOver2.length,
            primaryMainInitialCount: primaryMainInitial.length,
            primaryMainTotalCount: primaryMainAll.length,
            primaryNavCount: primaryNavAll.length,
            primaryMainInitial: primaryMainInitial.slice(0, 5),
            maxWidths: Array.from(maxWidthSet),
            alignmentIssues,
            btnVariantCount: btnVariants.length,
            btnVariants,
            chipTabVariantCount: chipTabVariants.length,
            chipTabVariants,
            rareBtnVariants: rareBtnVariants.slice(0, 5),
            radiusUsed: Array.from(radiusUsed),
            nonScaleRadii: Array.from(nonScaleRadii.values()),
            tableIssues: tableIssues.slice(0, 5),
            tableIssuesCount: tableIssues.length,
            navIssues: navIssues.slice(0, 5),
            navIssuesCount: navIssues.length,
            danglingSeps: danglingSeps.slice(0, 5),
            danglingSepsCount: danglingSeps.length,
            dangerPairs: dangerPairs.slice(0, 5),
            dangerPairsCount: dangerPairs.length,
            orphanGrids: orphanGrids.slice(0, 5),
            orphanGridsCount: orphanGrids.length,
            headingSizes,
            stickyLarge,
            headingDuplicates: headingDupes.slice(0, 10),
            headingDuplicatesCount: headingDupes.length,
            check13ExcludedCount,
            labelValueDuplicates: pairDupes.slice(0, 10),
            labelValueDuplicatesCount: pairDupes.length,
            nominalWraps: nominalWraps.slice(0, 10),
            nominalWrapsCount: nominalWraps.length,
            check14ExcludedSmallHeading,
            check14ExcludedSingleLineRange,
            overlaps: overlaps.slice(0, 10),
            overlapsCount: overlaps.length,
            check15ExcludedModal,
            check15ExcludedFixedSticky,
            mobileOverflowContainers: mobileOverflowContainers.slice(0, 15),
            mobileOverflowCount: mobileOverflowContainers.length,
            dataScrollExcludedCount,
            visuallyHiddenExcludedCount,
            dataScrollByType,
            emojiTextFindings: emojiTextFindings.slice(0, 15),
            emojiTextCount: emojiTextFindings.length,
            dashboardMobileOutOfBounds: dashboardMobileOutOfBounds.slice(0, 15),
            dashboardMobileOutOfBoundsCount: dashboardMobileOutOfBounds.length,
            adminTableClipFindings: adminTableClipFindings.slice(0, 15),
            adminTableClipCount: adminTableClipFindings.length,
            englishUiFindings: englishUiFindings.slice(0, 15),
            englishUiCount: englishUiFindings.length,
        };
    }, { isMobileView: isMobile, pagePrefix: prefix });

    // Check 12b: sticky/fixed overlapping buttons/links at bottom of page
    const stickyOverlaps = await page.evaluate(() => {
        window.scrollTo(0, document.body.scrollHeight);
        const fixedEls = Array.from(document.querySelectorAll('body *')).filter((el) => {
            const st = window.getComputedStyle(el);
            if (st.display === 'none' || st.visibility === 'hidden' || parseFloat(st.opacity) === 0) return false;
            return st.position === 'fixed' || st.position === 'sticky';
        }).map((el) => ({ el, r: el.getBoundingClientRect() })).filter((x) => x.r.width > 0 && x.r.height > 0 && x.r.height < window.innerHeight * 0.5);

        const overlaps = [];
        for (const target of document.querySelectorAll('footer a, footer button, main a, main button')) {
            const st = window.getComputedStyle(target);
            if (st.display === 'none' || st.visibility === 'hidden') continue;
            const tr = target.getBoundingClientRect();
            if (tr.width <= 0 || tr.height <= 0) continue;
            for (const f of fixedEls) {
                if (f.el.contains(target) || target.contains(f.el)) continue;
                const ix = Math.max(0, Math.min(tr.right, f.r.right) - Math.max(tr.left, f.r.left));
                const iy = Math.max(0, Math.min(tr.bottom, f.r.bottom) - Math.max(tr.top, f.r.top));
                if (ix * iy > tr.width * tr.height * 0.5) {
                    overlaps.push((target.innerText || target.getAttribute('aria-label') || 'btn').trim().slice(0, 25));
                    break;
                }
            }
        }
        window.scrollTo(0, 0);
        return overlaps.slice(0, 3);
    });

    data.stickyOverlaps = stickyOverlaps;
    data.stickyCount = data.stickyLarge.length + stickyOverlaps.length;
    return data;
}

async function runFunctionalChecks(page, prefix, isMobile) {
    const tests = [];
    const add = (name, ok, reason, selector) => tests.push({name, ok, reason, selector});

    if (prefix === '03-booking-create-empty' || prefix === '04-booking-create-filled') {
        // a. calGrid >= 28 visible day cells
        const a = await page.evaluate(() => {
            const grid = document.getElementById('calGrid');
            if (!grid) return {visible: 0, selector: '#calGrid'};
            let n = 0;
            for (const btn of grid.querySelectorAll('button[data-date]')) {
                const st = getComputedStyle(btn);
                const r = btn.getBoundingClientRect();
                const inside = Boolean(btn.offsetParent);
                if (st.display !== 'none' && st.visibility !== 'hidden' && parseFloat(st.opacity) > 0 && r.width > 0 && r.height > 0 && inside) n++;
            }
            return {visible: n, selector: '#calGrid'};
        });
        add('a. Kalender ≥28 sel hari terlihat', a.visible >= 28, `${a.visible} sel terlihat`, a.selector);

        // b. Toggle label matches calendar visibility
        const b = await page.evaluate(() => {
            const cal = document.getElementById('interactiveCalendar');
            const text = document.getElementById('toggleCalText');
            if (!cal || !text) return {ok: false, reason: 'elemen hilang', selector: '#toggleCalText'};
            const st = getComputedStyle(cal);
            const visible = st.display !== 'none' && st.visibility !== 'hidden' && parseFloat(st.opacity) > 0 && cal.getBoundingClientRect().height > 0 && cal.getBoundingClientRect().width > 0;
            const expected = visible ? 'Sembunyikan Kalender' : 'Tampilkan Kalender';
            return {ok: text.textContent.trim() === expected, reason: `label="${text.textContent.trim()}" terlihat=${visible}`, selector: '#toggleCalText'};
        });
        add('b. Label toggle sinkron', b.ok, b.reason, b.selector);

        // c. Click a future date → jadwal & ringkasan update
        const c = await page.evaluate(async () => {
            const iso = d => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
            const today = new Date();
            let target = null;
            const d = new Date(today);
            for (let i = 1; i <= 60; i++) {
                d.setDate(d.getDate() + 1);
                const s = iso(d);
                const btn = document.querySelector('#calGrid button[data-date="' + s + '"]:not([disabled])');
                if (btn) { target = s; btn.click(); break; }
            }
            if (!target) return {ok: false, reason: 'tidak ada tanggal masa depan', selector: '#calGrid'};
            // wait for sessions fetch & UI update
            for (let i = 0; i < 50; i++) {
                await new Promise(r => setTimeout(r, 100));
                const title = document.getElementById('detDateTitle');
                const cards = document.getElementById('detSessionsCards');
                const sum = document.getElementById('tDate');
                if (title && cards && cards.children.length > 0 && sum && !sum.textContent.includes('Belum pilih')) {
                    return {ok: true, reason: `date=${target} title="${title.textContent.trim()}" sessions=${cards.children.length} sum="${sum.textContent.trim()}"`, selector: '#calGrid button[data-date="' + target + '"]'};
                }
            }
            const title = document.getElementById('detDateTitle');
            const cards = document.getElementById('detSessionsCards');
            const sum = document.getElementById('tDate');
            return {ok: false, reason: `timeout title="${title ? title.textContent.trim() : '-'}" cards=${cards ? cards.children.length : 0} sum="${sum ? sum.textContent.trim() : '-'}"`, selector: '#calGrid button[data-date="' + target + '"]'};
        });
        add('c. Klik tanggal → jadwal & ringkasan update', c.ok, c.reason, c.selector);

        // d. Valid WA number → badge + centang + sejajar
        const d = await page.evaluate(async () => {
            const wa = document.getElementById('wa');
            const name = document.getElementById('name');
            const badge = document.getElementById('waStatusBadge');
            const icon = document.getElementById('waStatusIcon');
            if (!wa || !name || !badge) return {ok: false, reason: 'elemen hilang', selector: '#wa'};
            wa.value = '081234567890';
            wa.dispatchEvent(new Event('input', {bubbles: true}));
            await new Promise(r => setTimeout(r, 300));
            const stWa = wa.getBoundingClientRect();
            const stName = name.getBoundingClientRect();
            const dy = Math.abs(stWa.top - stName.top);
            const bSt = getComputedStyle(badge);
            const badgeVisible = bSt.display !== 'none' && bSt.visibility !== 'hidden' && parseFloat(bSt.opacity) > 0 && badge.getBoundingClientRect().width > 0 && badge.getBoundingClientRect().height > 0;
            return {ok: badgeVisible && badge.textContent.includes('Format nomor valid') && icon && icon.querySelector('svg') && dy <= 2, reason: `badge="${badge.textContent.trim()}" visible=${badgeVisible} icon=${!!icon.querySelector('svg')} dy=${Math.round(dy)}px`, selector: '#wa'};
        });
        add('d. WA valid → badge + centang + sejajar', d.ok, d.reason, d.selector);

        // e. Exactly one scheme selected
        const e = await page.evaluate(async () => {
            const dp = document.querySelector('.po[data-p="dp"]');
            if (dp) { dp.click(); await new Promise(r => setTimeout(r, 150)); }
            let sel = 0, selType = '';
            document.querySelectorAll('.po').forEach(x => { if (x.classList.contains('sel')) { sel++; selType = x.dataset.p; } });
            return {ok: sel === 1 && selType === 'dp', reason: `terpilih=${sel} tipe=${selType}`, selector: '.po'};
        });
        add('e. Tepat satu skema terpilih', e.ok, e.reason, e.selector);
    } else if (prefix === '05-booking-payment') {
        // initial exactly one method selected
        const m1 = await page.evaluate(() => {
            const btns = [document.getElementById('tabBtnBri'), document.getElementById('tabBtnDana'), document.getElementById('tabBtnCash')];
            let sel = 0; btns.forEach(b => { if (b && b.classList.contains('sel')) sel++; });
            const fee = document.getElementById('summaryAdminFeeVal');
            const tot = document.getElementById('summaryTotalFinalVal');
            const badge = document.getElementById('summaryAdminMethodBadge');
            return {ok: sel === 1, reason: `awal terpilih=${sel}`, selector: '#tabBtnBri,#tabBtnDana,#tabBtnCash', initialFee: fee ? fee.textContent.trim() : '-', initialTotal: tot ? tot.textContent.trim() : '-', initialBadge: badge ? badge.textContent.trim() : '-'};
        });
        add('05. Tepat satu metode terpilih awal', m1.ok, m1.reason, m1.selector);

        // switch dana → cash → bri; verify summary changes & exactly one sel
        let changed = false;
        for (const method of ['dana', 'cash', 'bri']) {
            const res = await page.evaluate(async (method) => {
                const btn = document.getElementById('tabBtn' + method.charAt(0).toUpperCase() + method.slice(1));
                if (btn) btn.click();
                await new Promise(r => setTimeout(r, 200));
                const btns = [document.getElementById('tabBtnBri'), document.getElementById('tabBtnDana'), document.getElementById('tabBtnCash')];
                let sel = 0; btns.forEach(b => { if (b && b.classList.contains('sel')) sel++; });
                const badge = document.getElementById('summaryAdminMethodBadge');
                const val = document.getElementById('summaryAdminFeeVal');
                const tot = document.getElementById('summaryTotalFinalVal');
                const row = document.getElementById('summaryAdminFeeRow');
                return {method, sel, badge: badge ? badge.textContent.trim() : '-', fee: val ? val.textContent.trim() : '-', total: tot ? tot.textContent.trim() : '-', rowHidden: row ? row.style.display === 'none' : false};
            }, method);
            if (method === 'dana') {
                changed = changed || (res.fee !== m1.initialFee || res.badge !== 'DANA 1,5%' || res.rowHidden !== false);
            }
            if (method === 'cash') {
                changed = changed || (res.badge !== 'Loket' || res.rowHidden !== true);
            }
        }
        add('05. Ringkasan Tagihan berubah saat metode diganti', changed, `fee/total/badge berubah di setiap metode`, '#summaryAdminFeeRow,#summaryTotalFinalVal,#summaryAdminMethodBadge');
    } else if (prefix === '18-admin-bookings-modal-detail' || prefix === '20-admin-bookings-modal-confirm') {
        const sc = await page.evaluate((pfx) => {
            const modalId = pfx.startsWith('18-') ? 'modalBookingDetail' : 'globalCustomConfirmModal';
            const modal = document.getElementById(modalId);
            if (!modal) return { ok: false, reason: 'modal tidak ditemukan', selector: '#' + modalId };
            const body = modal.querySelector('.overflow-y-auto');
            if (!body) return { ok: true, reason: 'modal tanpa footer menempel / tidak memerlukan scroll internal', selector: '#' + modalId };
            body.scrollTop = body.scrollHeight;
            const footer = modal.querySelector('div.shrink-0:last-child');
            const lastEl = body.lastElementChild;
            if (!footer || !lastEl) return { ok: true, reason: 'tidak ada footer menempel', selector: '#' + modalId };
            const lr = lastEl.getBoundingClientRect();
            const fr = footer.getBoundingClientRect();
            const gap = Math.round(fr.top - lr.bottom);
            return { ok: lr.bottom <= fr.top + 1, reason: `lastBottom=${Math.round(lr.bottom)}px, footerTop=${Math.round(fr.top)}px (jarak ${gap}px)`, selector: '#' + modalId };
        }, prefix);
        add(`${prefix.slice(0, 2)}. Gulir akhir isi modal tidak tertutup footer`, sc.ok, sc.reason, sc.selector);
    }
    return tests;
}

function getFindingsForBaseline(results) {
    const map = new Map();
    for (const r of results) {
        const id = `${r.viewport}:${r.prefix}`;
        if (r.redirected) {
            map.set(`${id}|redirect|${r.expectedPath}->${r.finalPath}`, 1);
            continue;
        }
        const s = r.structure;
        if (s.nestedCardsCount > 0) map.set(`${id}|nested|${s.nestedCardsOver2[0]?.selector}`, s.nestedCardsCount);
        if (s.primaryMainInitialCount > 1) map.set(`${id}|pri2`, s.primaryMainInitialCount);
        for (const a of s.alignmentIssues) map.set(`${id}|align|${a.selector}`, 1);
        if (s.btnVariantCount > 4) map.set(`${id}|btnvar`, s.btnVariantCount);
        if ((s.chipTabVariantCount || 0) > 2) map.set(`${id}|chiptab`, s.chipTabVariantCount);
        for (const nr of s.nonScaleRadii) map.set(`${id}|rad|${nr.radius}`, nr.count);
        for (const ti of s.tableIssues) map.set(`${id}|tbl|${ti.type}|${ti.selector}`, 1);
        for (const ni of s.navIssues) map.set(`${id}|nav|${ni.selector}`, 1);
        for (const ds of s.danglingSeps) map.set(`${id}|sep|${ds.selector}`, 1);
        for (const dp of s.dangerPairs) map.set(`${id}|dgr|${dp.pair}`, 1);
        for (const og of s.orphanGrids) map.set(`${id}|grid|${og.selector}`, 1);
        for (const hd of (s.headingDuplicates || [])) map.set(`${id}|duphead|${hd.text}`, hd.count);
        for (const lv of (s.labelValueDuplicates || [])) map.set(`${id}|duppair|${lv.pair}`, lv.count);
        for (const nw of (s.nominalWraps || [])) map.set(`${id}|wrap|${nw.type}|${nw.selector}`, nw.lines);
        for (const ov of (s.overlaps || [])) map.set(`${id}|overlap|${ov.a}|${ov.b}`, ov.area);
        if (r.h1Mismatch) map.set(`${id}|h1`, 1);
        if (s.stickyCount > 0) map.set(`${id}|sticky`, s.stickyCount);
    }
    return map;
}

function generateStructureMarkdown(results, baselineResults, isNewBaseline, check17Results = [], check18Results = []) {
    const redirectedResults = results.filter((r) => r.redirected);
    const measuredResults = results.filter((r) => !r.redirected);
    const lines = [];
    lines.push('# Laporan Audit Struktur UI — Jeep Wukirsari');
    lines.push('');
    lines.push(`Dihasilkan: ${new Date().toISOString()} | Total halaman × viewport: **${results.length}** | **TERALIHKAN**: **${redirectedResults.length}**`);
    lines.push('');

    if (redirectedResults.length > 0) {
        lines.push('## Halaman TERALIHKAN (tidak diukur)');
        for (const r of redirectedResults) {
            lines.push(`- **TERALIHKAN** \`${r.viewport}/${r.prefix}\`: \`${r.expectedPath}\` -> \`${r.finalPath}\``);
        }
        lines.push('');
    }

    // Diff baseline
    if (baselineResults && !isNewBaseline) {
        const curMap = getFindingsForBaseline(results);
        const baseMap = getFindingsForBaseline(baselineResults);
        let baru = 0; let selesai = 0; let tetap = 0;
        for (const k of curMap.keys()) { if (baseMap.has(k)) tetap++; else baru++; }
        for (const k of baseMap.keys()) { if (!curMap.has(k)) selesai++; }
        lines.push('## Perubahan sejak baseline');
        lines.push(`- **Temuan BARU**: ${baru} | **TERSELESAIKAN**: ${selesai} | **Tetap**: ${tetap}`);
        lines.push('');
    }

    // Agregat Situs-Wide
    const allBtnVariants = measuredResults.reduce((acc, r) => acc + r.structure.btnVariantCount, 0);
    const radiiSet = new Set();
    const mwSet = new Set();
    const h1ByArea = { public: new Set(), admin: new Set() };
    for (const r of measuredResults) {
        for (const rad of r.structure.radiusUsed) radiiSet.add(rad);
        for (const mw of r.structure.maxWidths) mwSet.add(mw);
        const area = r.prefix.includes('admin') ? 'admin' : 'public';
        for (const sz of (r.structure.headingSizes.h1 || [])) h1ByArea[area].add(`${r.viewport}:${sz}`);
    }

    const excl13 = measuredResults.reduce((acc, r) => acc + (r.structure.check13ExcludedCount || 0), 0);
    const excl14Head = measuredResults.reduce((acc, r) => acc + (r.structure.check14ExcludedSmallHeading || 0), 0);
    const excl14Range = measuredResults.reduce((acc, r) => acc + (r.structure.check14ExcludedSingleLineRange || 0), 0);
    const excl15Modal = measuredResults.reduce((acc, r) => acc + (r.structure.check15ExcludedModal || 0), 0);
    const excl15Fixed = measuredResults.reduce((acc, r) => acc + (r.structure.check15ExcludedFixedSticky || 0), 0);
    const excl19 = measuredResults.reduce((acc, r) => acc + (r.structure.dataScrollExcludedCount || 0), 0);
    const excl19VisHidden = measuredResults.reduce((acc, r) => acc + (r.structure.visuallyHiddenExcludedCount || 0), 0);

    lines.push('## Agregat Situs-Wide');
    lines.push(`- **Rata-rata varian tombol/halaman**: ${(allBtnVariants / Math.max(measuredResults.length, 1)).toFixed(1)} | **Skala radius**: ${Array.from(radiiSet).join(', ')}`);
    lines.push(`- **Container max-width**: ${Array.from(mwSet).join(', ') || '-'}`);
    lines.push(`- **Ukuran H1 Publik**: ${Array.from(h1ByArea.public).join(', ') || '-'} | **Admin**: ${Array.from(h1ByArea.admin).join(', ') || '-'}`);
    lines.push(`- **Aturan**: \`chip/tab\` (\`role="tab"\`, \`[aria-selected]\`, \`.chip-tab\`, toggle segmen) dihitung terpisah (maks 2 gaya, lihat \`DESIGN/STYLEGUIDE.md\` 5.1.1); \`[role="radio"]\`/\`[role="gridcell"]\` dikecualikan dari tombol aksi; \`5.Rad\` mengecualikan elemen dekoratif tanpa teks \`<= 10px\`; **Check 13** mengecualikan heading daftar berulang (\`.notification-title\`/induk list sama); **Check 14** mengukur baris teks aktual via \`Range.getClientRects()\` & mengecualikan heading uppercase \`<13px\`; **Check 15** mengecualikan lapisan \`fixed\`/\`sticky\` non-leluhur & area luar modal terbuka (\`18\`–\`20\`).`);
    lines.push(`- **Jumlah Kasus Dikecualikan**: Check 13 (daftar berulang): **${excl13}** | Check 14: **${excl14Head}** heading kecil + **${excl14Range}** sel 1-baris \`Range\` | Check 15: **${excl15Fixed}** \`fixed\`/\`sticky\` + **${excl15Modal}** luar modal | Check 19 (\`data-scroll\`): **${excl19}** + tersembunyi visual: **${excl19VisHidden}**`);
    lines.push('');

    // Ringkasan per Halaman (hanya baris yang punya temuan > 0 agar ringkas <= 150 baris)
    lines.push('## Ringkasan per Halaman (Baris Non-Nol)');
    lines.push('| Halaman | VP | 1.Card | 2.Pri | 3.Align | 4.Btn | 5.Rad | 6.Tbl | 7.Nav | 8.Sep | 9.Dgr | 10.Grid | 11.H1 | 12.Fix | 13.Dup | 14.Wrap | 15.Ovr |');
    lines.push('| :--- | :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |');
    for (const r of measuredResults) {
        const s = r.structure;
        const c = [
            s.nestedCardsCount,
            s.primaryMainInitialCount > 1 ? 1 : 0,
            s.alignmentIssues.length,
            (s.btnVariantCount > 4 ? s.rareBtnVariants.length || 1 : 0) + ((s.chipTabVariantCount || 0) > 2 ? 1 : 0),
            s.nonScaleRadii.length,
            s.tableIssuesCount,
            s.navIssuesCount,
            s.danglingSepsCount,
            s.dangerPairsCount,
            s.orphanGridsCount,
            r.h1Mismatch ? 1 : 0,
            s.stickyCount,
            s.headingDuplicatesCount,
            s.nominalWrapsCount,
            s.overlapsCount,
        ];
        if (c.every((v) => v === 0)) continue;
        lines.push(`| \`${r.prefix}\` | ${r.viewport} | ${c.join(' | ')} |`);
    }
    lines.push('');

    // Detail urut severity (maks 3 per check per halaman, total dibatasi agar <= 150 baris)
    lines.push('## Check 16: Uji Fungsional (`03`, `04`, `05`)');
    lines.push('| Halaman | VP | Uji | Status | Alasan / Selector |');
    lines.push('| :--- | :--- | :--- | :--- | :--- |');
    for (const r of measuredResults) {
        if (!r.functional || !r.functional.length) continue;
        for (const f of r.functional) {
            lines.push(`| \`${r.prefix}\` | ${r.viewport} | ${f.name} | **${f.ok ? 'LULUS' : 'GAGAL'}** | ${f.reason} (\`${f.selector}\`) |`);
        }
    }
    lines.push('');
    const detailItems = [];
    for (const r of measuredResults) {
        const s = r.structure;
        const tag = `${r.viewport}/${r.prefix}`;
        for (const x of s.nestedCardsOver2.slice(0, 3)) detailItems.push({ sev: 1, line: `- [S1 Kartu Bersarang d=${x.depth}] \`${tag}\`: \`${x.chain}\`` });
        if (s.primaryMainInitialCount > 1) detailItems.push({ sev: 2, line: `- [S2 Tombol Primer Ganda=${s.primaryMainInitialCount}] \`${tag}\`: ${s.primaryMainInitial.slice(0, 3).map((b) => `\`${b.selector}\` "${b.text}"`).join(', ')}` });
        for (const x of s.tableIssues.filter((t) => t.type === 'icon-align').slice(0, 3)) detailItems.push({ sev: 3, line: `- [S3 Ikon Tabel Tidak Sejajar] \`${tag}\`: \`${x.selector}\` (${x.detail})` });
        for (const x of s.dangerPairs.slice(0, 3)) detailItems.push({ sev: 4, line: `- [S4 Bahaya Salah Klik] \`${tag}\`: \`${x.pair}\` (${x.dist}px)` });
        for (const x of s.alignmentIssues.slice(0, 3)) detailItems.push({ sev: 5, line: `- [S5 Container] \`${tag}\`: \`${x.selector}\` (left Δ${x.leftDiff}px, width Δ${x.widthDiff}px)` });
        for (const x of s.navIssues.slice(0, 3)) detailItems.push({ sev: 5, line: `- [S5 Nav] \`${tag}\`: \`${x.selector}\` ${x.detail}` });
        for (const x of s.danglingSeps.slice(0, 3)) detailItems.push({ sev: 5, line: `- [S5 Pemisah] \`${tag}\`: \`${x.selector}\` "${x.char}"` });
        for (const x of s.orphanGrids.slice(0, 3)) detailItems.push({ sev: 5, line: `- [S5 Grid Yatim] \`${tag}\`: \`${x.selector}\` (${x.items} item, ${x.cols} kol)` });
        for (const x of s.nonScaleRadii.slice(0, 3)) detailItems.push({ sev: 6, line: `- [S6 Radius] \`${tag}\`: ${x.radius} (${x.count}x, \`${x.sample}\`)` });
        if (s.stickyCount > 0) detailItems.push({ sev: 6, line: `- [S6 Sticky/Fixed] \`${tag}\`: ${s.stickyLarge.map((a) => `${a.selector}(${a.heightPct}%)`).concat(s.stickyOverlaps).join(', ')}` });
        for (const hd of (s.headingDuplicates || []).slice(0, 5)) detailItems.push({ sev: 7, line: `- [S13 Duplikat Heading] \`${tag}\`: "${hd.text}" × ${hd.count} (${hd.selectors.slice(0, 3).join(', ')})` });
        for (const lv of (s.labelValueDuplicates || []).slice(0, 5)) detailItems.push({ sev: 8, line: `- [S13 Duplikat Label-Nilai] \`${tag}\`: "${lv.pair}" × ${lv.count} (${lv.selectors.slice(0, 3).join(', ')})` });
        for (const nw of (s.nominalWraps || []).slice(0, 5)) detailItems.push({ sev: 9, line: `- [S14 Nominal Membungkus] \`${tag}\`: \`${nw.selector}\` "${nw.text}" (${nw.lines} baris)` });
        for (const ov of (s.overlaps || []).slice(0, 5)) detailItems.push({ sev: 10, line: `- [S15 Tumpang Tindih] \`${tag}\`: \`${ov.a}\` "${ov.aText}" ↔ \`${ov.b}\` "${ov.bText}" (${ov.area}px²)` });
    }
    detailItems.sort((a, b) => a.sev - b.sev);
    const maxDetailLines = Math.max(10, 148 - lines.length);
    for (const d of detailItems.slice(0, maxDetailLines)) {
        lines.push(d.line);
    }
    if (detailItems.length > maxDetailLines) {
        lines.push(`- ...dan ${detailItems.length - maxDetailLines} temuan detail lainnya (lihat \`audit/structure.json\`).`);
    }
    lines.push('');

    lines.push('## Check 17: Fixed/Sticky vs Kotak QR (Halaman 06, Mobile)');
    lines.push('| Viewport | Status | Keterangan |');
    lines.push('| :--- | :--- | :--- |');
    if (!check17Results.length) {
        lines.push('| - | **TIDAK DIUJI** | Halaman 06 tidak termasuk target audit. |');
    } else {
        for (const c of check17Results) {
            lines.push(`| ${c.viewport} | **${c.ok ? 'LULUS' : 'GAGAL'}** | ${c.reason} (\`${c.selector}\`) |`);
        }
    }
    lines.push('');

    lines.push('## Check 18: Animasi Centang & prefers-reduced-motion (Halaman 06)');
    lines.push('| Reduced Motion | Status | Keterangan |');
    lines.push('| :--- | :--- | :--- |');
    if (!check18Results.length) {
        lines.push('| - | **TIDAK DIUJI** | Halaman 06 tidak tersedia. |');
    } else {
        for (const c of check18Results) {
            lines.push(`| \`${c.reducedMotion}\` | **${c.ok ? 'LULUS' : 'GAGAL'}** | ${c.reason} (\`${c.selector}\`) |`);
        }
    }
    lines.push('');
    lines.push('## Check 19-21: Mobile Overflow, Emoji Terender, Kontrol Dashboard');
    const c19Rows = measuredResults.filter((r) => r.viewport === 'mobile' && (r.structure.mobileOverflowCount || 0) > 0);
    const totalDataScrollExcl = measuredResults.reduce((acc, r) => acc + (r.structure.dataScrollExcludedCount || 0), 0);
    const totalVisHiddenExcl = measuredResults.reduce((acc, r) => acc + (r.structure.visuallyHiddenExcludedCount || 0), 0);
    const dsTabs = measuredResults.reduce((acc, r) => acc + (r.structure.dataScrollByType?.tabs || 0), 0);
    const dsCarousel = measuredResults.reduce((acc, r) => acc + (r.structure.dataScrollByType?.carousel || 0), 0);
    const dsTable = measuredResults.reduce((acc, r) => acc + (r.structure.dataScrollByType?.table || 0), 0);
    lines.push(`- **Check 19 (Mobile overflow-x)**: ${c19Rows.length} halaman (${c19Rows.map((r) => `\`${r.prefix}\` (${r.structure.mobileOverflowCount})`).join(', ') || '0'}) | Pengecualian \`data-scroll\`: **${totalDataScrollExcl}** (tabs: ${dsTabs}, carousel: ${dsCarousel}, table: ${dsTable}) | Pengecualian tersembunyi visual (\`sr-only\`/\`clip-path\`/off-screen): **${totalVisHiddenExcl}**`);
    const c20Rows = measuredResults.filter((r) => (r.structure.emojiTextCount || 0) > 0);
    lines.push(`- **Check 20 (Emoji/piktograf terender)**: ${c20Rows.length} halaman×vp (${c20Rows.slice(0, 5).map((r) => `\`${r.viewport}/${r.prefix}\`: ${r.structure.emojiTextCount}`).join(', ') || '0'})`);
    const c21Row = measuredResults.find((r) => r.viewport === 'mobile' && r.prefix === '16-admin-dashboard');
    lines.push(`- **Check 21 (Dashboard mobile kontrol keluar viewport)**: ${c21Row ? (c21Row.structure.dashboardMobileOutOfBoundsCount || 0) : 'TIDAK DIUJI'}`);
    const c22Rows = measuredResults.filter((r) => (r.viewport === 'desktop' || r.viewport === 'wide') && (r.structure.adminTableClipCount || 0) > 0);
    const c22Details = c22Rows.slice(0, 5).map((r) => {
        const first = r.structure.adminTableClipFindings[0];
        return `\`${r.viewport}/${r.prefix}\` ${first.selector} (+${first.diffPx}px)`;
    }).join(', ');
    lines.push(`- **Check 22 (Admin desktop/wide tabel terpotong)**: ${c22Rows.length} halaman×vp${c22Details ? ` (${c22Details})` : ''}`);
    const c23Rows = measuredResults.filter((r) => (r.structure.englishUiCount || 0) > 0);
    const c23Details = c23Rows.slice(0, 5).map((r) => {
        const first = r.structure.englishUiFindings[0];
        return `\`${r.viewport}/${r.prefix}\`: "${first.text}"`;
    }).join(', ');
    lines.push(`- **Check 23 (Teks UI Inggris bawaan Laravel)**: ${c23Rows.length} halaman×vp${c23Details ? ` (${c23Details})` : ''}`);
    lines.push('');
    return lines.join('\n');
}

async function run() {
    const args = parseArgs(process.argv.slice(2));
    ensureDir(AUDIT_DIR);
    ensureDir(AUTH_DIR);

    const targets = await fetchDbTargets();
    const allJobs = getJobs(targets);

    if (args.list) {
        for (const j of allJobs) console.log(`${j.prefix}  [${j.auth}]  ${j.url}  — ${j.state}`);
        return;
    }

    const jobs = args.only
        ? allJobs.filter((j) => args.only.some((q) => j.prefix.includes(q) || j.name.includes(q) || j.num === q))
        : allJobs;

    if (jobs.length === 0) {
        console.error('Tidak ada halaman yang cocok dengan --only.');
        process.exit(1);
    }

    const needUser = jobs.some((j) => j.auth === 'user');
    const needAdmin = jobs.some((j) => j.auth === 'admin');
    const server = await ensureServer();
    const browser = await chromium.launch({ headless: true });

    try {
        await createStorageStates(browser, needUser, needAdmin);
        const results = [];

        for (const vp of VIEWPORTS) {
            console.log(`\n=== Structure Audit: ${vp.name} (${vp.width}x${vp.height}) ===`);
            const contexts = {};
            for (const role of ['guest', 'user', 'admin']) {
                const needRole = jobs.some((j) => j.auth === role);
                if (!needRole) continue;
                const ctxOpts = {
                    viewport: { width: vp.width, height: vp.height },
                    isMobile: vp.isMobile,
                    hasTouch: vp.hasTouch,
                    reducedMotion: 'reduce',
                };
                if (role === 'user') ctxOpts.storageState = path.join(AUTH_DIR, 'user.json');
                if (role === 'admin') ctxOpts.storageState = path.join(AUTH_DIR, 'admin.json');
                contexts[role] = await browser.newContext(ctxOpts);
            }

            for (const job of jobs) {
                const ctx = contexts[job.auth];
                const page = await ctx.newPage();
                try {
                    await page.goto(`${BASE_URL}${job.url}`, { waitUntil: 'domcontentloaded', timeout: 30000 });
                    await page.waitForLoadState('networkidle', { timeout: 6000 }).catch(() => { });
                    if (job.beforeCapture) {
                        await job.beforeCapture(page);
                    }
                    await preparePage(page, job.name !== 'auth-login-error');
                    const redirectCheck = checkRedirect(job.url, page.url(), Boolean(job.allowRedirect));
                    if (redirectCheck.redirected) {
                        console.log(`  [${vp.name}] TERALIHKAN ${job.prefix}: ${redirectCheck.expectedPath} -> ${redirectCheck.finalPath}`);
                        results.push({
                            prefix: job.prefix,
                            name: job.name,
                            url: job.url,
                            viewport: vp.name,
                            redirected: true,
                            expectedPath: redirectCheck.expectedPath,
                            finalPath: redirectCheck.finalPath,
                            structure: null,
                            functional: [],
                        });
                        continue;
                    }
                    const structure = await runStructureAudit(page, vp.isMobile, job.prefix);
                    const functional = (job.prefix.includes('03-') || job.prefix.includes('04-') || job.prefix.includes('05-') || job.prefix.startsWith('18-') || job.prefix.startsWith('20-')) ? await runFunctionalChecks(page, job.prefix, vp.isMobile) : [];
                    console.log(`  [${vp.name}] ${job.prefix} (${job.url})`);
                    results.push({
                        prefix: job.prefix,
                        name: job.name,
                        url: job.url,
                        viewport: vp.name,
                        redirected: false,
                        expectedPath: redirectCheck.expectedPath,
                        finalPath: redirectCheck.finalPath,
                        structure,
                        functional,
                    });
                } finally {
                    await page.close();
                }
            }
            for (const ctx of Object.values(contexts)) await ctx.close();
        }

        // Check 17: halaman 06 (mobile 360x640 & 390x844) — tidak ada elemen fixed/sticky
        // yang kotaknya beririsan dengan kotak QR setelah halaman digulir sampai QR terlihat.
        const check17Results = [];
        const successJob = jobs.find((j) => j.prefix === '06-booking-success');
        if (successJob && successJob.auth === 'guest') {
            for (const vp of [
                { name: 'mobile-360', width: 360, height: 640, isMobile: true, hasTouch: true },
                { name: 'mobile-390', width: 390, height: 844, isMobile: true, hasTouch: true },
            ]) {
                const ctx = await browser.newContext({
                    viewport: { width: vp.width, height: vp.height },
                    isMobile: vp.isMobile,
                    hasTouch: vp.hasTouch,
                    reducedMotion: 'reduce',
                });
                const page = await ctx.newPage();
                try {
                    await page.goto(`${BASE_URL}${successJob.url}`, { waitUntil: 'domcontentloaded', timeout: 30000 });
                    await page.waitForLoadState('networkidle', { timeout: 6000 }).catch(() => { });
                    await page.waitForTimeout(200);
                    await preparePage(page, false);
                    const res = await page.evaluate(async () => {
                        const qrImg = document.querySelector('img[alt^="QR Code Tiket"]');
                        const qr = qrImg ? (qrImg.closest('.rounded-2xl') || qrImg) : document.getElementById('qrFallback');
                        if (!qr) return { ok: false, reason: 'kotak QR tidak ditemukan', selector: 'img[alt^="QR Code Tiket"]' };

                        qr.scrollIntoView({ block: 'center', inline: 'center' });
                        await new Promise((resolve) => setTimeout(resolve, 200));

                        const qrRect = qr.getBoundingClientRect();
                        if (qrRect.width <= 0 || qrRect.height <= 0) {
                            return { ok: false, reason: 'kotak QR tidak terlihat setelah digulir', selector: 'img[alt^="QR Code Tiket"]' };
                        }

                        const fixedEls = Array.from(document.querySelectorAll('body *')).filter((el) => {
                            const st = window.getComputedStyle(el);
                            if (st.display === 'none' || st.visibility === 'hidden' || parseFloat(st.opacity) === 0) return false;
                            return st.position === 'fixed' || st.position === 'sticky';
                        }).map((el) => ({ el, r: el.getBoundingClientRect() }))
                          .filter((x) => x.r.width > 0 && x.r.height > 0);

                        const overlaps = [];
                        for (const f of fixedEls) {
                            if (f.el.contains(qr) || qr.contains(f.el)) continue;
                            const ix = Math.max(0, Math.min(qrRect.right, f.r.right) - Math.max(qrRect.left, f.r.left));
                            const iy = Math.max(0, Math.min(qrRect.bottom, f.r.bottom) - Math.max(qrRect.top, f.r.top));
                            if (ix > 0 && iy > 0) {
                                const id = f.el.id ? `#${f.el.id}` : f.el.tagName.toLowerCase();
                                overlaps.push(`${id} (${Math.round(ix * iy)}px²)`);
                            }
                        }

                        return {
                            ok: overlaps.length === 0,
                            reason: overlaps.length === 0
                                ? 'tidak ada elemen fixed/sticky beririsan dengan kotak QR'
                                : `beririsan dengan: ${overlaps.slice(0, 3).join(', ')}`,
                            selector: 'img[alt^="QR Code Tiket"]',
                        };
                    });
                    check17Results.push({ viewport: vp.name, ...res });
                    console.log(`  [Check 17 ${vp.name}] ${res.ok ? 'LULUS' : 'GAGAL'} — ${res.reason}`);
                } finally {
                    await page.close();
                    await ctx.close();
                }
            }
        }

        // Check 18: halaman 06 (booking success) — animasi centang responsif terhadap prefers-reduced-motion
        const check18Results = [];
        if (successJob && successJob.auth === 'guest') {
            const desktopVp = { name: 'desktop', width: 1440, height: 900, isMobile: false, hasTouch: false };
            
            for (const motionPref of ['no-preference', 'reduce']) {
                const ctx = await browser.newContext({
                    viewport: { width: desktopVp.width, height: desktopVp.height },
                    isMobile: desktopVp.isMobile,
                    hasTouch: desktopVp.hasTouch,
                    reducedMotion: motionPref,
                });
                const page = await ctx.newPage();
                try {
                    await page.goto(`${BASE_URL}${successJob.url}`, { waitUntil: 'domcontentloaded', timeout: 30000 });
                    await page.waitForLoadState('networkidle', { timeout: 6000 }).catch(() => { });
                    await page.waitForTimeout(200);

                    const res = await page.evaluate((motionPref) => {
                        const wrapper = document.querySelector('.checkmark-wrapper');
                        if (!wrapper) return { ok: false, reason: 'elemen .checkmark-wrapper tidak ditemukan', selector: '.checkmark-wrapper' };
                        
                        const st = window.getComputedStyle(wrapper);
                        const animName = st.animationName;
                        const hasAnim = animName && animName !== 'none';
                        
                        if (motionPref === 'no-preference') {
                            return {
                                ok: hasAnim,
                                reason: hasAnim ? `animationName="${animName}" aktif` : 'animationName=none (animasi tidak aktif)',
                                selector: '.checkmark-wrapper',
                            };
                        } else {
                            return {
                                ok: !hasAnim,
                                reason: !hasAnim ? 'animationName=none (animasi dimatikan)' : `animationName="${animName}" (animasi tetap jalan, seharusnya dimatikan)`,
                                selector: '.checkmark-wrapper',
                            };
                        }
                    }, motionPref);
                    
                    check18Results.push({ reducedMotion: motionPref, ...res });
                    console.log(`  [Check 18 ${motionPref}] ${res.ok ? 'LULUS' : 'GAGAL'} — ${res.reason}`);
                } finally {
                    await page.close();
                    await ctx.close();
                }
            }
        }

        const getArea = (r) => (r.prefix.includes('admin') || r.prefix.includes('auth-')) ? 'admin' : 'public';
        for (const vpName of VIEWPORTS.map((v) => v.name)) {
            for (const area of ['public', 'admin']) {
                const subset = results.filter((r) => !r.redirected && r.viewport === vpName && r.prefix !== '01-home' && getArea(r) === area);
                const freq = new Map();
                for (const r of subset) {
                    const sz = r.structure.headingSizes.h1?.[0];
                    if (sz) freq.set(sz, (freq.get(sz) || 0) + 1);
                }
                let modalSz = null; let maxF = 0;
                for (const [sz, f] of freq.entries()) { if (f > maxF) { maxF = f; modalSz = sz; } }
                for (const r of subset) {
                    const sz = r.structure.headingSizes.h1?.[0];
                    r.h1Mismatch = Boolean(modalSz && sz && sz !== modalSz);
                }
            }
        }

        let baselineResults = null;
        if (fs.existsSync(STRUCTURE_BASELINE_JSON)) {
            try { baselineResults = JSON.parse(fs.readFileSync(STRUCTURE_BASELINE_JSON, 'utf8')).results || null; } catch { }
        }
        fs.writeFileSync(STRUCTURE_JSON, JSON.stringify({ generatedAt: new Date().toISOString(), results }, null, 2), 'utf8');
        if (args.updateBaseline) {
            fs.writeFileSync(STRUCTURE_BASELINE_JSON, JSON.stringify({ generatedAt: new Date().toISOString(), results }, null, 2), 'utf8');
        }
        const md = generateStructureMarkdown(results, baselineResults, args.updateBaseline, check17Results, check18Results);
        fs.writeFileSync(STRUCTURE_MD, md, 'utf8');
        console.log(`\nAudit struktur selesai! Output: audit/structure.json, audit/STRUCTURE.md (${md.split('\n').length} baris)${args.updateBaseline ? ', audit/structure-baseline.json (updated)' : ''}`);
    } finally {
        await browser.close();
        if (server) server.kill();
    }
}

run().catch((err) => {
    console.error(err);
    process.exit(1);
});
