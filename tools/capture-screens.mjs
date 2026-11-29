import { chromium } from 'playwright';
import { execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import {
    AUTH_DIR,
    BASE_URL,
    ROOT_DIR,
    VIEWPORTS,
    createStorageStates,
    ensureDir,
    ensureServer,
    fetchDbTargets,
    getJobs,
    parseArgs,
    preparePage,
} from './shared-pages.mjs';

const OUT_DIR = path.join(ROOT_DIR, 'screenshots');
const MAX_SLICE_HEIGHT = 1600;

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
