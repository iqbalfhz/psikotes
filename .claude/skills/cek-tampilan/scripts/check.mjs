// Cek tampilan lewat Chrome DevTools Protocol tanpa dependensi (Node 22+, Chrome/Edge).
// Pakai: node check.mjs [--base=URL] [--pages=/,/tes] [--out=DIR] [--browser=PATH]
import { spawn } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const args = Object.fromEntries(process.argv.slice(2).map((arg) => {
    const [key, ...value] = arg.replace(/^--/, '').split('=');
    return [key, value.join('=') || true];
}));

const base = String(args.base ?? appUrl()).replace(/\/$/, '');
const outDir = String(args.out ?? join(tmpdir(), 'cek-tampilan'));
const pages = String(args.pages ?? '/,tes,riwayat,tentang,disclaimer,admin/login').split(',').map(normalizePage).filter(Boolean);
const variants = [
    { name: 'desktop-terang', width: 1280, dark: false },
    { name: 'desktop-gelap', width: 1280, dark: true },
    { name: 'ponsel-terang', width: 390, dark: false },
    { name: 'ponsel-gelap', width: 390, dark: true },
];
const expectedFonts = ['Plus Jakarta Sans Variable', 'Newsreader Variable'];
const problems = [];
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

// Git Bash mengubah "/tes" jadi "C:/Program Files/Git/tes"; kembalikan ke path URL.
function normalizePage(token) {
    const page = token.trim().replace(/^[A-Za-z]:[\\/].*?[\\/]Git[\\/]?/, '/').replace(/\\/g, '/');

    return page === '' ? null : `/${page.replace(/^\/+/, '')}`;
}

function appUrl() {
    const match = existsSync('.env') ? readFileSync('.env', 'utf8').match(/^APP_URL=(.+)$/m) : null;

    return match ? match[1].trim().replace(/^["']|["']$/g, '') : 'http://psikotes.test';
}

function stop(message) {
    console.error(`BERHENTI ${message}`);
    process.exit(2);
}

function report(passed, label, detail = '') {
    console.log(`${passed ? 'OK     ' : 'MASALAH'} ${label}${detail ? `: ${detail}` : ''}`);
    if (!passed) {
        problems.push(label);
    }
}

async function assetSource() {
    if (existsSync('public/hot')) {
        const hot = readFileSync('public/hot', 'utf8').trim();
        try {
            const response = await fetch(`${hot}/@vite/client`, { signal: AbortSignal.timeout(30000) });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
        } catch (error) {
            stop(`public/hot menunjuk ke ${hot}, tapi dev server Vite tidak merespons (${error.message}). Minta pengguna menjalankan ulang \`npm run dev\`; jangan matikan prosesnya atau hapus public/hot tanpa izin.`);
        }

        return `dev server ${hot}`;
    }
    if (!existsSync('public/build/manifest.json')) {
        stop('Tidak ada public/hot maupun public/build/manifest.json. Jalankan `npm run build` dulu.');
    }

    return 'hasil build (public/build)';
}

function findBrowser() {
    const candidates = [
        args.browser,
        process.env.CEK_TAMPILAN_BROWSER,
        'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
        'C:/Program Files/Microsoft/Edge/Application/msedge.exe',
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
        process.env.LOCALAPPDATA && join(process.env.LOCALAPPDATA, 'Google/Chrome/Application/chrome.exe'),
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        '/Applications/Microsoft Edge.app/Contents/MacOS/Microsoft Edge',
        '/usr/bin/google-chrome',
        '/usr/bin/chromium',
        '/usr/bin/chromium-browser',
        '/usr/bin/microsoft-edge',
    ].filter(Boolean).map(String);

    return candidates.find((path) => existsSync(path)) ?? stop('Chrome/Edge tidak ditemukan. Beri path lewat --browser=... atau env CEK_TAMPILAN_BROWSER.');
}

class Cdp {
    nextId = 1;
    pending = new Map();
    listeners = new Map();

    async open(url) {
        this.ws = new WebSocket(url);
        await new Promise((resolve, reject) => {
            this.ws.addEventListener('open', resolve, { once: true });
            this.ws.addEventListener('error', reject, { once: true });
        });
        this.ws.addEventListener('message', (event) => {
            const message = JSON.parse(event.data);
            if (message.id) {
                const call = this.pending.get(message.id);
                this.pending.delete(message.id);
                message.error ? call?.reject(new Error(message.error.message)) : call?.resolve(message.result ?? {});

                return;
            }
            for (const listener of [...(this.listeners.get(message.method) ?? [])]) {
                listener(message.params);
            }
        });
    }

    send(method, params = {}) {
        const id = this.nextId++;
        this.ws.send(JSON.stringify({ id, method, params }));

        return new Promise((resolve, reject) => this.pending.set(id, { resolve, reject }));
    }

    on(method, listener) {
        this.listeners.set(method, [...(this.listeners.get(method) ?? []), listener]);
    }

    once(method, timeoutMs) {
        return new Promise((resolve, reject) => {
            const timer = setTimeout(() => reject(new Error(`timeout menunggu ${method}`)), timeoutMs);
            const listener = (params) => {
                clearTimeout(timer);
                this.listeners.set(method, this.listeners.get(method).filter((item) => item !== listener));
                resolve(params);
            };
            this.on(method, listener);
        });
    }

    async evaluate(expression) {
        const result = await this.send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
        if (result.exceptionDetails) {
            throw new Error(result.exceptionDetails.exception?.description ?? result.exceptionDetails.text);
        }

        return result.result.value;
    }
}

async function launch(browserPath, profile) {
    const browser = spawn(browserPath, [
        '--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', '--hide-scrollbars',
        '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank',
    ], { stdio: 'ignore' });

    const portFile = join(profile, 'DevToolsActivePort');
    for (let attempt = 0; attempt < 100 && !existsSync(portFile); attempt++) {
        await sleep(100);
    }
    const port = existsSync(portFile) ? readFileSync(portFile, 'utf8').split('\n')[0].trim() : null;
    if (!port) {
        browser.kill();
        stop('Browser headless tidak membuka port debugging.');
    }
    const targets = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json();
    const page = targets.find((target) => target.type === 'page');

    return { browser, wsUrl: page.webSocketDebuggerUrl };
}

async function load(cdp, action) {
    const loaded = cdp.once('Page.loadEventFired', 30000);
    await action();
    await loaded;
    await cdp.evaluate('document.fonts.ready.then(() => true)');
    await sleep(400);
}

async function emulate(cdp, variant) {
    await cdp.send('Emulation.setDeviceMetricsOverride', { width: variant.width, height: 900, deviceScaleFactor: 1, mobile: variant.width < 600 });
    await cdp.send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: variant.dark ? 'dark' : 'light' }] });
}

async function checkPage(cdp, path, variant, errors) {
    const label = `${path} ${variant.name}`;
    errors.length = 0;
    await emulate(cdp, variant);
    await load(cdp, () => cdp.send('Page.navigate', { url: base + path }));

    const state = await cdp.evaluate(`({
        dark: document.documentElement.classList.contains('dark'),
        overflow: document.documentElement.scrollWidth - window.innerWidth,
        fonts: [...document.fonts].filter((font) => font.status === 'loaded').map((font) => font.family.replace(/["']/g, '')),
    })`);
    const missingFonts = expectedFonts.filter((font) => !state.fonts.includes(font));
    const found = [
        state.dark !== variant.dark && `class .dark ${state.dark ? 'ada' : 'tidak ada'} padahal perangkat ${variant.dark ? 'gelap' : 'terang'}`,
        missingFonts.length && `font belum termuat: ${missingFonts.join(', ')}`,
        state.overflow > 1 && `scroll horizontal, lebih lebar ${state.overflow}px dari layar`,
        errors.length && `error console: ${errors.slice(0, 3).join(' | ')}`,
    ].filter(Boolean);
    report(found.length === 0, label, found.join('; '));

    const { cssContentSize } = await cdp.send('Page.getLayoutMetrics');
    const shot = await cdp.send('Page.captureScreenshot', {
        format: 'png',
        captureBeyondViewport: true,
        clip: { x: 0, y: 0, width: variant.width, height: Math.min(Math.ceil(cssContentSize.height), 6000), scale: 1 },
    });
    const slug = path === '/' ? 'beranda' : path.replace(/^\//, '').replace(/[^a-z0-9]+/gi, '-');
    writeFileSync(join(outDir, `${slug}-${variant.name}.png`), Buffer.from(shot.data, 'base64'));
}

async function checkToggle(cdp, path) {
    await emulate(cdp, variants[0]);
    await load(cdp, () => cdp.send('Page.navigate', { url: base + path }));
    if (!(await cdp.evaluate("!!document.querySelector('[data-theme-toggle]')"))) {
        console.log(`-       ${path} tidak punya tombol mode; cek tombol dilewati`);

        return;
    }
    const state = () => cdp.evaluate(`({
        dark: document.documentElement.classList.contains('dark'),
        stored: localStorage.getItem('theme'),
        pressed: document.querySelector('[data-theme-toggle]').getAttribute('aria-pressed'),
    })`);
    const click = () => cdp.evaluate("document.querySelector('[data-theme-toggle]').click()");

    await cdp.evaluate("localStorage.removeItem('theme')");
    await load(cdp, () => cdp.send('Page.reload'));
    await click();
    let current = await state();
    report(current.dark && current.stored === 'dark' && current.pressed === 'true', `${path} tombol mode: klik pertama ke gelap dan tersimpan`, JSON.stringify(current));
    await load(cdp, () => cdp.send('Page.reload'));
    current = await state();
    report(current.dark && current.pressed === 'true', `${path} tombol mode: pilihan bertahan setelah reload`, JSON.stringify(current));
    await click();
    current = await state();
    report(!current.dark && current.stored === 'light', `${path} tombol mode: klik kedua kembali ke terang`, JSON.stringify(current));
    await cdp.evaluate("localStorage.removeItem('theme')");
}

const source = await assetSource();
try {
    await fetch(base, { signal: AbortSignal.timeout(30000) });
} catch (error) {
    stop(`${base} tidak bisa dibuka (${error.message}).`);
}
mkdirSync(outDir, { recursive: true });
console.log(`Situs ${base}, aset dari ${source}`);
console.log(`Screenshot: ${outDir}${outDir.includes('\\') ? '\\' : '/'}<halaman>-<varian>.png (beranda = /)`);

const profile = mkdtempSync(join(tmpdir(), 'cek-tampilan-profile-'));
const { browser, wsUrl } = await launch(findBrowser(), profile);
const cdp = new Cdp();
const errors = [];
try {
    await cdp.open(wsUrl);
    cdp.on('Runtime.exceptionThrown', (params) => errors.push(params.exceptionDetails.exception?.description?.split('\n')[0] ?? params.exceptionDetails.text));
    cdp.on('Runtime.consoleAPICalled', (params) => params.type === 'error' && errors.push(params.args.map((arg) => arg.value ?? arg.description).join(' ')));
    cdp.on('Log.entryAdded', (params) => params.entry.level === 'error' && errors.push(`${params.entry.text} ${params.entry.url ?? ''}`.trim()));
    await Promise.all([cdp.send('Page.enable'), cdp.send('Runtime.enable'), cdp.send('Log.enable')]);

    for (const path of pages) {
        for (const variant of variants) {
            await checkPage(cdp, path, variant, errors);
        }
    }
    const togglePage = pages.find((path) => !path.startsWith('/admin'));
    if (togglePage) {
        await checkToggle(cdp, togglePage);
    }
} catch (error) {
    report(false, 'skrip berhenti di tengah jalan', error.message);
} finally {
    cdp.ws?.close();
    browser.kill();
    await sleep(500);
    try {
        rmSync(profile, { recursive: true, force: true, maxRetries: 5, retryDelay: 200 });
    } catch {}
}

console.log(problems.length ? `\n${problems.length} MASALAH ditemukan.` : '\nSemua cek lulus.');
process.exit(problems.length ? 1 : 0);
