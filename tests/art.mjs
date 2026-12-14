// Screenshots 1-5 for the listing, from WordPress Playground. The banner and
// icon are not made here: they come from the shared perxel/brand-assets
// sandbox (entry `falling-effects` in src/data/plugins.js), captured at 4x into
// .claude/assets-src/*-master.png and exported with sips.
// Run: perl -e 'alarm 600; exec @ARGV' node tests/art.mjs
// Reuses a Playground on :9400 if one is running (see smoke.mjs), else starts one.
import { spawn } from 'node:child_process';
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { extname, join, normalize } from 'node:path';
import { chromium } from 'playwright';

const root = new URL('..', import.meta.url).pathname;
const PORT = 9400;
const H = `http://127.0.0.1:${PORT}`;
const ORG = join(root, '.wordpress-org');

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

const snow = { preset: 'snow-fresh', colors: [{ c: '#ffffff', w: 1 }], edge: 0.35, edge_color: '#5e6560', size_min: 5, size_max: 18, density: 140, crystals: 0.25, speed: 50, wind: 14, gusts: 0.3, sway: 14, tumble: 0, interaction: 'push', settle: false };
const hover = async (p, ids) => {
	for (const id of ids) {
		await p.hover(`#wp-admin-bar-${id} > .ab-item`);
		await p.waitForTimeout(400);
	}
};

// 1: snow with the fine-tuning panel open.
await set(snow);
await shot(`${H}/?pxfe-tune=1`, join(ORG, 'screenshot-1.png'));
console.log('screenshot-1 (snow + fine-tuning panel)');

// 2: hoa mai and hoa đào petals.
await set({ preset: 'mai-dao', colors: [{ c: '#ffd23f', w: 1 }, { c: '#ffb7c5', w: 1 }], edge: 0.25, edge_color: '#7a5a2a', size_min: 16, size_max: 40, density: 60, speed: 45, wind: 10, sway: 40, tumble: 0.85, tumble_speed: 1.6, spin: 0.8, crystals: 0 });
await shot(`${H}/`, join(ORG, 'screenshot-2.png'), 4000, null, anon);
console.log('screenshot-2 (mai + đào petals)');

// 3: the admin bar menu, Effect open.
await set({ ...snow, end: '2026-12-26 23:59', audience: 'admins' });
await shot(`${H}/?pxfe-tune=0`, join(ORG, 'screenshot-3.png'), 2500, (p) => hover(p, ['pxfe', 'pxfe-effect']));
console.log('screenshot-3 (admin bar menu)');

// 4: settle at the bottom.
await set({ ...snow, preset: 'snow-still', wind: 0, gusts: 0, speed: 60, density: 160, settle: true, settle_height: 70, melt: 0.1 });
await shot(`${H}/`, join(ORG, 'screenshot-4.png'), 9000, null, anon);
console.log('screenshot-4 (settle)');

// 5: the settings page.
await set({ ...snow, start: '2026-12-14 10:00', end: '2026-12-26 23:59', audience: 'users', audience_users: ['admin'] });
await shot(`${H}/wp-admin/options-general.php?page=pxfe`, join(ORG, 'screenshot-5.png'), 800);
console.log('screenshot-5 (settings page)');

// 6: custom images.
await set({ preset: 'custom', images: imgs.map((id, n) => ({ id, w: n === 0 ? 2 : 1 })), edge: 0, size_min: 22, size_max: 46, density: 45, speed: 50, wind: 0, sway: 30, tumble: 0.6, tumble_speed: 1.2, spin: 0.6, settle: false });
await shot(`${H}/`, join(ORG, 'screenshot-6.png'), 5000, null, anon);
console.log('screenshot-6 (custom images)');

await browser.close();
server.close();
process.exit(0);
