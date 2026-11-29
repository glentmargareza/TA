import { chromium } from 'playwright';
import { execSync, spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const BASE_URL = 'http://127.0.0.1:8000';
const ROOT_DIR = process.cwd();
const OUT_DIR = path.join(ROOT_DIR, 'screenshots');
const AUTH_DIR = path.join(ROOT_DIR, 'tools', '.auth');
const MAX_SLICE_HEIGHT = 1600;

const VIEWPORTS = [
    { name: 'desktop', width: 1440, height: 900, isMobile: false, hasTouch: false },
    { name: 'mobile', width: 390, height: 844, isMobile: true, hasTouch: true },
];

function parseArgs(argv) {
    const args = { list: false, only: null };
    for (let i = 0; i < argv.length; i++) {
        const a = argv[i];
        if (a === '--list') {
            args.list = true;
        } else if (a.startsWith('--only=')) {
            args.only = a.slice('--only='.length).split(',').map((s) => s.trim()).filter(Boolean);
        } else if (a === '--only' && argv[i + 1]) {
            args.only = argv[++i].split(',').map((s) => s.trim()).filter(Boolean);
        }
    }
    return args;
}

function getJobs(targets) {
    return [
        // Guest / Publik & Transaksi & Auth
        { num: '01', name: 'home', prefix: '01-home', auth: 'guest', url: '/', role: 'Publik (Guest)', state: 'Halaman beranda utama' },
        { num: '02', name: 'package-detail', prefix: '02-package-detail', auth: 'guest', url: `/packages/${targets.packageSlug}`, role: 'Publik (Guest)', state: 'Detail paket wisata (Tab Itinerary)' },
        {
            num: '02', name: 'package-detail-ketentuan', prefix: '02-package-detail-ketentuan', auth: 'guest', url: `/packages/${targets.packageSlug}`, role: 'Publik (Guest)', state: 'Detail paket wisata (Tab Ketentuan aktif)',
            beforeCapture: async (p) => {
                const btn = p.locator('button[onclick*="switchTab(\'ketentuan\'"]').first();
                if (await btn.count()) await btn.click();
            },
        },
        { num: '03', name: 'booking-create-empty', prefix: '03-booking-create-empty', auth: 'guest', url: '/booking', role: 'Publik (Guest)', state: 'Form booking kosong' },
        {
            num: '04', name: 'booking-create-filled', prefix: '04-booking-create-filled', auth: 'guest', url: '/booking', role: 'Publik (Guest)', state: 'Form booking terisi sebagian',
            beforeCapture: async (p) => {
                // 1. Pilih paket ke-2 (Medium Trip A) jika ada & konfirmasi modal jika muncul
                const pkgBtns = p.locator('#pkgs button');
                if ((await pkgBtns.count()) > 1) {
                    await pkgBtns.nth(1).click();
                    await p.waitForTimeout(150);
                    const confirmYes = p.locator('#pkgConfirmYes');
                    if (await confirmYes.isVisible().catch(() => false)) {
                        await confirmYes.click();
                    }
                } else if (await pkgBtns.count()) {
                    await pkgBtns.first().click();
                }
                await p.waitForTimeout(200);

                // 2. Pilih tanggal tersedia di kalender (hari ke-2 yang aktif)
                const calBtns = p.locator('#calGrid button:not([disabled])');
                if ((await calBtns.count()) > 1) {
                    await calBtns.nth(1).click();
                } else if (await calBtns.count()) {
                    await calBtns.first().click();
                }
                await p.waitForTimeout(600);

                // 3. Pilih sesi jam yang tersedia
                const slotBtns = p.locator('#detSessionsCards button:not([disabled])');
                if (await slotBtns.count()) {
                    await slotBtns.first().click();
                }

                // 4. Ubah jumlah peserta (4 -> 6 orang = 2 Jeep)
                const paxPlus = p.locator('#paxPlus');
                if (await paxPlus.count()) {
                    await paxPlus.click();
                    await paxPlus.click();
                }

                // 5. Isi kontak pemesan (input terlihat: #name, #wa, #notes)
                await p.fill('#name', 'Budi Santoso').catch(() => {});
                await p.fill('#wa', '081234567890').catch(() => {});
                await p.fill('#notes', 'Mohon siapkan helm anak untuk keluarga.').catch(() => {});
                await p.waitForTimeout(200);
            },
        },
        { num: '05', name: 'booking-payment', prefix: '05-booking-payment', auth: 'guest', url: `/booking/${targets.pendingCode}/payment`, role: 'Publik (Guest)', state: 'Halaman pembayaran reservasi' },
        { num: '06', name: 'booking-success', prefix: '06-booking-success', auth: 'guest', url: `/booking/${targets.successCode}/success`, role: 'Publik (Guest)', state: 'E-tiket boarding pass & QR Code' },
        { num: '07', name: 'ticket-show-public', prefix: '07-ticket-show-public', auth: 'guest', url: `/tiket/${targets.successCode}`, role: 'Publik (Guest)', state: 'Verifikasi QR e-tiket publik' },
        { num: '08', name: 'reviews-index', prefix: '08-reviews-index', auth: 'guest', url: '/ulasan', role: 'Publik (Guest)', state: 'Daftar ulasan wisatawan' },
        { num: '09', name: 'legal-terms', prefix: '09-legal-terms', auth: 'guest', url: '/syarat-ketentuan', role: 'Publik (Guest)', state: 'Syarat & Ketentuan' },
        { num: '10', name: 'legal-privacy', prefix: '10-legal-privacy', auth: 'guest', url: '/kebijakan-privasi', role: 'Publik (Guest)', state: 'Kebijakan Privasi' },
        { num: '11', name: 'auth-login', prefix: '11-auth-login', auth: 'guest', url: '/login', role: 'Tamu', state: 'Halaman login normal' },
        {
            num: '12', name: 'auth-login-error', prefix: '12-auth-login-error', auth: 'guest', url: '/login', role: 'Tamu', state: 'Error validasi form login',
            beforeCapture: async (p) => {
                await p.fill('input[name="email"]', 'salah@wukirsari.com');
                await p.fill('input[name="password"]', 'passwordsalah');
                await Promise.all([
                    p.waitForNavigation({ waitUntil: 'load', timeout: 15000 }),
                    p.click('button[type="submit"]'),
                ]);
            },
        },
        { num: '13', name: 'auth-register', prefix: '13-auth-register', auth: 'guest', url: '/register', role: 'Tamu', state: 'Halaman registrasi akun wisatawan' },

        // User
        { num: '14', name: 'user-profile', prefix: '14-user-profile', auth: 'user', url: '/profile', role: 'Wisatawan (User)', state: 'Profil & riwayat booking' },
        { num: '15', name: 'user-cek-tiket', prefix: '15-user-cek-tiket', auth: 'user', url: `/cek-tiket?code=${targets.successCode}`, role: 'Wisatawan (User)', state: 'Hasil pencarian tiket mandiri' },

        // Admin
        { num: '16', name: 'admin-dashboard', prefix: '16-admin-dashboard', auth: 'admin', url: '/admin', role: 'Admin', state: 'Dashboard & Omzet' },
        { num: '17', name: 'admin-bookings', prefix: '17-admin-bookings', auth: 'admin', url: '/admin/bookings', role: 'Admin', state: 'Daftar manajemen booking' },
        {
            num: '18', name: 'admin-bookings-modal-detail', prefix: '18-admin-bookings-modal-detail', auth: 'admin', url: '/admin/bookings', role: 'Admin', state: 'Modal detail booking terbuka', viewportOnly: true,
            beforeCapture: async (p) => {
                const btn = p.locator('button[onclick*="openBookingDetailModal"]').first();
                if (await btn.count()) await btn.click();
            },
        },
        {
            num: '19', name: 'admin-bookings-modal-assign', prefix: '19-admin-bookings-modal-assign', auth: 'admin', url: '/admin/bookings', role: 'Admin', state: 'Modal penugasan driver & jeep terbuka', viewportOnly: true,
            beforeCapture: async (p) => {
                const btn = p.locator('button[onclick*="openAssignModal"]').first();
                if (await btn.count()) await btn.click();
            },
        },
        {
            num: '20', name: 'admin-bookings-modal-confirm', prefix: '20-admin-bookings-modal-confirm', auth: 'admin', url: '/admin/bookings', role: 'Admin', state: 'Modal konfirmasi batal/hapus terbuka', viewportOnly: true,
            beforeCapture: async (p) => {
                const btn = p.locator('button[title="Batalkan booking"]').first();
                if (await btn.count()) await btn.click();
            },
        },
        { num: '21', name: 'admin-scanner', prefix: '21-admin-scanner', auth: 'admin', url: '/admin/scanner', role: 'Admin', state: 'QR Scanner e-tiket loket' },
        { num: '22', name: 'admin-ticket-scan', prefix: '22-admin-ticket-scan', auth: 'admin', url: `/admin/scan/${targets.dpCode}`, role: 'Admin', state: 'Verifikasi tiket loket (status DP_PAID)' },
        { num: '23', name: 'admin-armada', prefix: '23-admin-armada', auth: 'admin', url: '/admin/armada', role: 'Admin', state: 'Monitoring armada Jeep & driver' },
        { num: '24', name: 'admin-packages', prefix: '24-admin-packages', auth: 'admin', url: '/admin/paket', role: 'Admin', state: 'Kelola paket wisata' },
        { num: '25', name: 'admin-schedules', prefix: '25-admin-schedules', auth: 'admin', url: '/admin/jadwal', role: 'Admin', state: 'Kelola jadwal sesi' },
        { num: '26', name: 'admin-expenses', prefix: '26-admin-expenses', auth: 'admin', url: '/admin/pengeluaran', role: 'Admin', state: 'Manajemen pengeluaran operasional' },
        { num: '27', name: 'admin-reports-penjualan', prefix: '27-admin-reports-penjualan', auth: 'admin', url: '/admin/laporan', role: 'Admin', state: 'Laporan Penjualan (Tab default)' },
        { num: '28', name: 'admin-reports-laba-rugi', prefix: '28-admin-reports-laba-rugi', auth: 'admin', url: '/admin/laporan?tab=laba_rugi', role: 'Admin', state: 'Laporan Laba Rugi (Tab laba_rugi)' },
        { num: '29', name: 'admin-reviews', prefix: '29-admin-reviews', auth: 'admin', url: '/admin/ulasan', role: 'Admin', state: 'Manajemen ulasan wisatawan' },
        { num: '30', name: 'admin-notifications', prefix: '30-admin-notifications', auth: 'admin', url: '/admin/notifikasi', role: 'Admin', state: 'Notifikasi & log aktivitas' },
        ...[
            { key: 'akun', num: '31', label: 'Tab Profil & Keamanan' },
            { key: 'usaha', num: '32', label: 'Tab Identitas Usaha' },
            { key: 'beranda', num: '33', label: 'Tab Tampilan Beranda' },
            { key: 'operasional', num: '34', label: 'Tab Operasional Trip' },
            { key: 'pembayaran', num: '35', label: 'Tab Pembayaran' },
        ].map((tab) => ({
            num: tab.num,
            name: `admin-settings-${tab.key}`,
            prefix: `${tab.num}-admin-settings-${tab.key}`,
            auth: 'admin',
            url: '/admin/pengaturan',
            role: 'Admin',
            state: `Pengaturan (${tab.label})`,
            beforeCapture: async (p) => {
                const tabBtn = p.locator(`#tab-btn-${tab.key}`);
                if (await tabBtn.count()) await tabBtn.click();
            },
        })),
    ];
}

function ensureDir(dir) {
    fs.mkdirSync(dir, { recursive: true });
}

async function isServerUp(url) {
    try {
        const res = await fetch(url, { method: 'HEAD' });
        return res.ok || res.status < 500;
    } catch {
        return false;
    }
}

async function ensureServer() {
    if (await isServerUp(BASE_URL)) {
        return null;
    }
    console.log('Starting local Laravel server on http://127.0.0.1:8000 ...');
    const proc = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', '--port=8000'], {
        cwd: ROOT_DIR,
        stdio: 'ignore',
        detached: false,
    });
    for (let i = 0; i < 40; i++) {
        if (await isServerUp(BASE_URL)) {
            return proc;
        }
        await new Promise((r) => setTimeout(r, 500));
    }
    proc.kill();
    throw new Error('Failed to start php artisan serve on 127.0.0.1:8000');
}

function fetchDbTargets() {
    const phpScript = `
        require 'vendor/autoload.php';
        $app = require_once 'bootstrap/app.php';
        $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
        $pkg = App\\Models\\Package::where('is_active', true)->orderBy('price_per_jeep')->first();
        $pending = App\\Models\\Booking::where('booking_status', 'PENDING')->where('lock_expires_at', '>', now())->latest()->first()
            ?? App\\Models\\Booking::where('booking_status', 'PENDING')->latest()->first();
        $paid = App\\Models\\Booking::where('booking_status', 'FULL_PAID')->latest()->first()
            ?? App\\Models\\Booking::whereIn('booking_status', ['DP_PAID', 'COMPLETED'])->latest()->first();
        $dp = App\\Models\\Booking::where('booking_status', 'DP_PAID')->latest()->first() ?? $paid;
        echo json_encode([
            'packageSlug' => $pkg ? $pkg->slug : 'short-trip',
            'pendingCode' => $pending ? $pending->booking_code : 'WKR-DM101',
            'successCode' => $paid ? $paid->booking_code : 'WKR-DM112',
            'dpCode' => $dp ? $dp->booking_code : 'WKR-DM107',
        ]);
    `;
    const out = execSync(`php -r "${phpScript.replace(/\r?\n/g, ' ').replace(/"/g, '\\"')}"`, {
        cwd: ROOT_DIR,
        encoding: 'utf8',
    });
    return JSON.parse(out.trim());
}

async function createStorageStates(browser, needUser, needAdmin) {
    ensureDir(AUTH_DIR);

    if (needAdmin) {
        const adminCtx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
        const adminPage = await adminCtx.newPage();
        await adminPage.goto(`${BASE_URL}/login`, { waitUntil: 'load', timeout: 15000 });
        await adminPage.fill('input[name="email"]', 'admin@wukirsari.com');
        await adminPage.fill('input[name="password"]', 'admin123');
        await Promise.all([
            adminPage.waitForNavigation({ waitUntil: 'load', timeout: 15000 }),
            adminPage.click('button[type="submit"]'),
        ]);
        await adminCtx.storageState({ path: path.join(AUTH_DIR, 'admin.json') });
        await adminCtx.close();
    }

    if (needUser) {
        const userCtx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
        const userPage = await userCtx.newPage();
        await userPage.goto(`${BASE_URL}/login`, { waitUntil: 'load', timeout: 15000 });
        await userPage.fill('input[name="email"]', 'user@gmail.com');
        await userPage.fill('input[name="password"]', 'user123');
        await Promise.all([
            userPage.waitForNavigation({ waitUntil: 'load', timeout: 15000 }),
            userPage.click('button[type="submit"]'),
        ]);
        await userCtx.storageState({ path: path.join(AUTH_DIR, 'user.json') });
        await userCtx.close();
    }
}

async function preparePage(page) {
    await page.waitForLoadState('networkidle', { timeout: 6000 }).catch(() => {});
    await page.addStyleTag({
        content: `
            *, *::before, *::after {
                animation-duration: 0s !important;
                animation-delay: 0s !important;
                transition-duration: 0s !important;
                transition-delay: 0s !important;
                scroll-behavior: auto !important;
            }
        `,
    });

    await page.evaluate(async () => {
        if (document.fonts && document.fonts.ready) {
            await document.fonts.ready;
        }
        const toastContainer = document.getElementById('global-toast-container');
        if (toastContainer) {
            toastContainer.innerHTML = '';
        }
        if (window.Chart && window.Chart.instances) {
            const instances = Object.values(window.Chart.instances);
            for (const chart of instances) {
                if (chart && typeof chart.update === 'function') {
                    chart.update('none');
                }
            }
        }
    });

    await page.waitForTimeout(300);
}

function removeOldPrefixFiles(dir, prefix) {
    if (!fs.existsSync(dir)) return;
    for (const file of fs.readdirSync(dir)) {
        if (file === `${prefix}.jpg` || file.startsWith(`${prefix}_part`)) {
            fs.unlinkSync(path.join(dir, file));
        }
    }
}

async function capturePage(page, vpName, job, indexRows) {
    const dir = path.join(OUT_DIR, vpName);
    ensureDir(dir);
    removeOldPrefixFiles(dir, job.prefix);

    if (job.viewportOnly) {
        const fileName = `${job.prefix}.jpg`;
        await page.screenshot({
            path: path.join(dir, fileName),
            type: 'jpeg',
            quality: 85,
            fullPage: false,
        });
        indexRows.push({ fileName: `${vpName}/${fileName}`, viewport: vpName, route: job.url, role: job.role, state: job.state });
        return;
    }

    const dims = await page.evaluate(() => ({
        width: document.documentElement.clientWidth,
        height: Math.max(
            document.body.scrollHeight,
            document.documentElement.scrollHeight
        ),
    }));

    if (dims.height <= MAX_SLICE_HEIGHT) {
        const fileName = `${job.prefix}.jpg`;
        await page.screenshot({
            path: path.join(dir, fileName),
            type: 'jpeg',
            quality: 85,
            fullPage: true,
        });
        indexRows.push({ fileName: `${vpName}/${fileName}`, viewport: vpName, route: job.url, role: job.role, state: job.state });
        return;
    }

    const totalParts = Math.ceil(dims.height / MAX_SLICE_HEIGHT);
    for (let i = 0; i < totalParts; i++) {
        const y = i * MAX_SLICE_HEIGHT;
        const sliceH = Math.min(MAX_SLICE_HEIGHT, dims.height - y);
        const fileName = `${job.prefix}_part${i + 1}.jpg`;
        await page.screenshot({
            path: path.join(dir, fileName),
            type: 'jpeg',
            quality: 85,
            fullPage: true,
            clip: {
                x: 0,
                y,
                width: dims.width,
                height: sliceH,
            },
        });
        indexRows.push({
            fileName: `${vpName}/${fileName}`,
            viewport: vpName,
            route: job.url,
            role: job.role,
            state: `${job.state} (bagian ${i + 1}/${totalParts})`,
        });
    }
}

function readExistingIndexRows() {
    const indexPath = path.join(OUT_DIR, 'INDEX.md');
    if (!fs.existsSync(indexPath)) return [];
    const lines = fs.readFileSync(indexPath, 'utf8').split(/\r?\n/);
    const rows = [];
    for (const line of lines) {
        if (!line.startsWith('| `')) continue;
        const cols = line.split('|').slice(1, -1).map((c) => c.trim());
        if (cols.length >= 5) {
            rows.push({
                fileName: cols[0].replace(/^`|`$/g, ''),
                viewport: cols[1],
                route: cols[2].replace(/^`|`$/g, ''),
                role: cols[3],
                state: cols[4],
            });
        }
    }
    return rows;
}

function writeIndexMd(rows) {
    const sorted = [...rows].sort((a, b) => a.fileName.localeCompare(b.fileName));
    const mdLines = [
        '# INDEX Screenshot Review Desain — Jeep Wukirsari',
        '',
        `Total file: **${sorted.length}** gambar (Desktop \`1440x900\` & Mobile \`390x844\`, JPEG quality 85, maks. tinggi 1600px/segmen).`,
        '',
        '| Nama File | Viewport | Route | Peran | State yang Difoto |',
        '| :--- | :--- | :--- | :--- | :--- |',
        ...sorted.map((r) => `| \`${r.fileName}\` | ${r.viewport} | \`${r.route}\` | ${r.role} | ${r.state} |`),
        '',
    ];
    fs.writeFileSync(path.join(OUT_DIR, 'INDEX.md'), mdLines.join('\n'), 'utf8');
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

    const isPartial = Array.isArray(args.only) && args.only.length > 0;
    if (!isPartial && fs.existsSync(OUT_DIR)) {
        fs.rmSync(OUT_DIR, { recursive: true, force: true });
    }
    ensureDir(OUT_DIR);

    const serverProc = await ensureServer();
    const targets = fetchDbTargets();
    console.log('Dynamic targets:', targets);

    let jobs = getJobs(targets);
    if (isPartial) {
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
        console.log(`Mode --only aktif: memotret ${jobs.length} state halaman.`);
    }

    const needUser = jobs.some((j) => j.auth === 'user');
    const needAdmin = jobs.some((j) => j.auth === 'admin');

    const browser = await chromium.launch({ headless: true });
    const capturedRows = [];

    try {
        await createStorageStates(browser, needUser, needAdmin);

        for (const vp of VIEWPORTS) {
            console.log(`\n=== Capturing viewport: ${vp.name} (${vp.width}x${vp.height}) ===`);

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
                    await page.goto(`${BASE_URL}${job.url}`, { waitUntil: 'load', timeout: 15000 });
                    await preparePage(page);
                    if (job.beforeCapture) {
                        await job.beforeCapture(page);
                        await preparePage(page);
                    }
                    await capturePage(page, vp.name, job, capturedRows);
                }

                await ctx.close();
            }
        }

        if (isPartial) {
            const existingRows = readExistingIndexRows();
            const capturedPrefixes = jobs.map((j) => j.prefix);
            const keptRows = existingRows.filter((r) => {
                const base = r.fileName.split('/')[1] || '';
                return !capturedPrefixes.some((pfx) => base === `${pfx}.jpg` || base.startsWith(`${pfx}_part`));
            });
            writeIndexMd([...keptRows, ...capturedRows]);

            const partialZip = path.join(ROOT_DIR, 'screenshots-partial.zip');
            if (fs.existsSync(partialZip)) fs.unlinkSync(partialZip);
            const stageDir = path.join(ROOT_DIR, 'tools', '.partial-stage');
            if (fs.existsSync(stageDir)) fs.rmSync(stageDir, { recursive: true, force: true });
            for (const r of capturedRows) {
                const src = path.join(OUT_DIR, r.fileName);
                const dest = path.join(stageDir, r.fileName);
                ensureDir(path.dirname(dest));
                fs.copyFileSync(src, dest);
            }
            execSync(`powershell -NoProfile -Command "Compress-Archive -Path 'tools/.partial-stage/*' -DestinationPath 'screenshots-partial.zip' -Force"`, {
                cwd: ROOT_DIR,
                stdio: 'inherit',
            });
            fs.rmSync(stageDir, { recursive: true, force: true });
            const zipSizeMb = (fs.statSync(partialZip).size / (1024 * 1024)).toFixed(2);
            console.log(`\nDone! ${capturedRows.length} partial screenshots saved. screenshots-partial.zip size: ${zipSizeMb} MB`);
        } else {
            writeIndexMd(capturedRows);
            const zipPath = path.join(ROOT_DIR, 'screenshots.zip');
            if (fs.existsSync(zipPath)) fs.unlinkSync(zipPath);
            execSync(`powershell -NoProfile -Command "Compress-Archive -Path 'screenshots/*' -DestinationPath 'screenshots.zip' -Force"`, {
                cwd: ROOT_DIR,
                stdio: 'inherit',
            });
            const zipSizeMb = (fs.statSync(zipPath).size / (1024 * 1024)).toFixed(2);
            console.log(`\nDone! ${capturedRows.length} screenshots saved. screenshots.zip size: ${zipSizeMb} MB`);
        }
    } finally {
        await browser.close();
        if (serverProc) {
            serverProc.kill();
        }
    }
}

run().catch((err) => {
    console.error(err);
    process.exit(1);
});
