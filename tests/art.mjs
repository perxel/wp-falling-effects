// Listing art and screenshots: screenshots 1-5 from WordPress Playground,
// then the banner and icon masters from .claude/assets-src/*.html (with the
// real engine falling across them), exported with sips.
// Run: perl -e 'alarm 600; exec @ARGV' node tests/art.mjs
// Reuses a Playground on :9400 if one is running (see smoke.mjs), else starts one.
import { spawn, execFileSync } from 'node:child_process';
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { extname, join, normalize } from 'node:path';
import { chromium } from 'playwright';

const root = new URL('..', import.meta.url).pathname;
const PORT = 9400;
const H = `http://127.0.0.1:${PORT}`;
const ORG = join(root, '.wordpress-org');
const SRC = join(root, '.claude/assets-src');

const types = { '.html': 'text/html', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.png': 'image/png' };
const server = createServer(async (req, res) => {
	try {
		const p = normalize(join(root, decodeURIComponent(new URL(req.url, 'http://x').pathname)));
		if (!p.startsWith(root)) throw new Error('outside');
		res.writeHead(200, { 'content-type': types[extname(p)] || 'application/octet-stream' });
		res.end(await readFile(p));
	} catch (e) {
		res.writeHead(404);
		res.end();
	}
}).listen(0);
const S = `http://127.0.0.1:${server.address().port}`;

let pg = null;
const running = await fetch(H, { redirect: 'manual', signal: AbortSignal.timeout(3000) }).then(() => true, () => false);
if (!running) {
	pg = spawn('npx', ['-y', '@wp-playground/cli@latest', 'server', `--port=${PORT}`, `--mount=${root}:/wordpress/wp-content/plugins/perxel-falling-effects`, `--mount=${root}tests/playground:/wordpress/wp-content/mu-plugins`], { stdio: ['ignore', 'pipe', 'pipe'], detached: true });
	process.on('exit', () => {
		try {
			process.kill(-pg.pid, 'SIGTERM');
		} catch (e) {}
	});
	await new Promise((done, fail) => {
		const t = setTimeout(() => fail(new Error('Playground did not start in 240 s')), 240000);
		const on = (b) => /Ready!/.test(String(b)) && (clearTimeout(t), done());
		pg.stdout.on('data', on);
		pg.stderr.on('data', on);
	});
}

const browser = await chromium.launch({ args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
ctx.setDefaultTimeout(8000);
const json = async (q) => {
	const p = await ctx.newPage();
	const r = await p.goto(`${H}/?${q}`, { timeout: 30000 });
	const t = await r.text();
	await p.close();
	return JSON.parse(t);
};

// Fixture PNGs from the SVGs (WordPress won't take SVG uploads by default).
{
	const p = await browser.newPage({ viewport: { width: 128, height: 128 } });
	for (const n of ['star', 'bell', 'gift', 'ornament']) {
		await p.setContent(`<style>html,body{margin:0;background:transparent}</style><img src="${S}/tests/fixtures/${n}.svg" width="128" height="128">`);
		await p.waitForTimeout(200);
		await p.screenshot({ path: join(root, `tests/fixtures/${n}.png`), omitBackground: true });
	}
	await p.close();
}

const base = { enabled: true, start: '', end: '', where: 'all', pages: [], audience: 'everyone', seed: 20261225 };
const set = (s) => json('pxfe_test_set=' + encodeURIComponent(JSON.stringify({ ...base, ...s })));
const anon = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const shot = async (url, file, wait = 4000, before, c = ctx) => {
	const p = await c.newPage();
	await p.goto(url, { timeout: 30000, waitUntil: 'load' });
	if (before) await before(p);
	await p.waitForTimeout(wait);
	await p.screenshot({ path: file });
	await p.close();
};

await json('pxfe_test_activate=1');
await json('pxfe_test_front=1');
await json('pxfe_test_login=administrator');
const imgs = [];
for (const n of ['gift', 'star', 'ornament', 'bell']) imgs.push((await json(`pxfe_test_media=${n}.png`)).id);

const snow = { preset: 'snow', colors: [{ c: '#ffffff', w: 1 }], edge: 0.35, edge_color: '#5e6560', size_min: 7, size_max: 28, density: 150, crystals: 0.7, speed: 55, sway: 18, tumble: 0 };
await set(snow);
await shot(`${H}/?pxfe-tune`, join(ORG, 'screenshot-1.png'));
console.log('screenshot-1 (snow + tuner)');

await set({ preset: 'mai-dao', colors: [{ c: '#ffd23f', w: 1 }, { c: '#ffb7c5', w: 1 }], edge: 0.25, edge_color: '#7a5a2a', size_min: 16, size_max: 38, density: 70, speed: 45, sway: 40, tumble: 0.85, tumble_speed: 1.6, spin: 0.8 });
await shot(`${H}/`, join(ORG, 'screenshot-2.png'), 4000, null, anon);
console.log('screenshot-2 (hoa mai + hoa đào)');

await set({ ...snow, start: '2026-12-14 10:00', end: '2026-12-26 23:59', audience: 'logged-in' });
await shot(`${H}/wp-admin/options-general.php?page=pxfe`, join(ORG, 'screenshot-3.png'), 500, (p) =>
	p.evaluate(() => {
		const t = [...document.querySelectorAll('.pxui-rows__title')].find((e) => e.textContent.trim().toLowerCase() === 'when');
		if (t) window.scrollTo(0, t.getBoundingClientRect().top + window.scrollY - 40);
	})
);
console.log('screenshot-3 (admin: When / Where)');

await set({ preset: 'custom', images: imgs.map((id, n) => ({ id, w: n === 0 ? 2 : 1 })), edge: 0, size_min: 22, size_max: 46, density: 45, speed: 50, sway: 30, tumble: 0.6, tumble_speed: 1.2, spin: 0.6 });
await shot(`${H}/`, join(ORG, 'screenshot-4.png'), 5000, null, anon);
console.log('screenshot-4 (custom images)');

// 5: the same page with two seeds, side by side.
const half = await browser.newContext({ viewport: { width: 720, height: 900 } });
for (const [n, seed] of [
	[1, 11],
	[2, 777],
]) {
	await set({ ...snow, seed, crystals: 1, size_min: 12, size_max: 40, density: 140, depth: 0.5, soft_near: 0.1, edge: 0.3 });
	const p = await half.newPage();
	await p.goto(`${H}/`, { timeout: 30000 });
	await p.waitForTimeout(4000);
	await p.screenshot({ path: `/tmp/pxfe-seed-${n}.png` });
	await p.close();
}
await half.close();
{
	const p = await browser.newPage({ viewport: { width: 1440, height: 900 } });
	const b64 = async (f) => 'data:image/png;base64,' + (await readFile(f)).toString('base64');
	await p.setContent(`<style>body{margin:0;display:flex;font:600 18px -apple-system,sans-serif}div{position:relative}span{position:absolute;left:16px;bottom:16px;background:#000b;color:#fff;padding:6px 12px;border-radius:4px}div+div{border-left:4px solid #fff}</style>
		<div><img src="${await b64('/tmp/pxfe-seed-1.png')}"><span>Seed 11</span></div><div><img src="${await b64('/tmp/pxfe-seed-2.png')}" style="margin-left:-4px"><span>Seed 777</span></div>`);
	await p.screenshot({ path: join(ORG, 'screenshot-5.png') });
	await p.close();
}
console.log('screenshot-5 (two seeds)');

// Banner and icon masters, then the exact sizes.
{
	const p = await browser.newPage({ viewport: { width: 1544, height: 500 }, deviceScaleFactor: 2 });
	await p.goto(`${S}/.claude/assets-src/template.html`);
	await p.waitForTimeout(2500);
	await p.screenshot({ path: join(SRC, 'banner-master.png') });
	await p.close();
	const q = await browser.newPage({ viewport: { width: 256, height: 256 }, deviceScaleFactor: 4 });
	await q.goto(`${S}/.claude/assets-src/icon.html`);
	await q.waitForTimeout(2500);
	await q.screenshot({ path: join(SRC, 'icon-master.png'), omitBackground: true });
	await q.close();
}
const sips = (...a) => execFileSync('sips', a, { stdio: 'ignore' });
sips('-z', '500', '1544', join(SRC, 'banner-master.png'), '--out', join(ORG, 'banner-1544x500.png'));
sips('-z', '250', '772', join(SRC, 'banner-master.png'), '--out', join(ORG, 'banner-772x250.png'));
sips('-z', '256', '256', join(SRC, 'icon-master.png'), '--out', join(ORG, 'icon-256x256.png'));
sips('-z', '128', '128', join(SRC, 'icon-master.png'), '--out', join(ORG, 'icon-128x128.png'));
console.log('banner + icon');

await browser.close();
server.close();
process.exit(0);
