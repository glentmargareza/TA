import { chromium } from 'playwright';
import { BASE_URL, ensureServer, fetchDbTargets } from './shared-pages.mjs';

const server = await ensureServer().catch(() => null);
const targets = fetchDbTargets();
const url = `${BASE_URL}/booking/${targets.successCode}/success`;
console.log('URL', url);
const browser = await chromium.launch({ headless: true });
for (const vp of [{ width: 360, height: 640 }, { width: 390, height: 844 }]) {
    const ctx = await browser.newContext({ viewport: vp, isMobile: true, hasTouch: true });
    const page = await ctx.newPage();
    await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForLoadState('networkidle', { timeout: 6000 }).catch(() => {});
    await page.waitForTimeout(500);
    const info = await page.evaluate(() => {
        const imgs = Array.from(document.images).filter(i => (i.alt || '').includes('QR Code'));
        const qrImg = imgs[0];
        const box = qrImg ? qrImg.parentElement : null;
        const card = document.getElementById('eticketCard');
        function rect(el) { if (!el) return null; const r = el.getBoundingClientRect(); return { top: Math.round(r.top), bottom: Math.round(r.bottom), left: Math.round(r.left), right: Math.round(r.right), w: Math.round(r.width), h: Math.round(r.height) }; }
        const fixed = Array.from(document.querySelectorAll('body *')).filter(el => {
            const st = getComputedStyle(el);
            return (st.position === 'fixed' || st.position === 'sticky') && st.display !== 'none' && st.visibility !== 'hidden';
        }).map(el => ({ sel: (el.tagName + (el.id ? '#' + el.id : '')), pos: getComputedStyle(el).position, rect: rect(el) }));
        return {
            vw: innerWidth, vh: innerHeight,
            scrollY: scrollY,
            header: rect(document.getElementById('mainNavbar')),
            card: rect(card),
            qrBox: rect(box),
            qrImg: rect(qrImg),
            fixed
        };
    });
    console.log(JSON.stringify({ vp, ...info }, null, 2));
    await ctx.close();
}
await browser.close();
if (server) server.kill();
