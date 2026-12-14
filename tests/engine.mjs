// Headless check of the engine on tests/demo.html: every preset at 1440x900
// and 390x844 for 5 s. Logs renderer, count, FPS, drawn pixels and console
// errors; screenshots to tests/out/. Hard cap: run with `perl -e 'alarm 600; exec @ARGV' node tests/engine.mjs`.
import { createServer } from 'node:http';
import { readFile, mkdir } from 'node:fs/promises';
import { extname, join, normalize } from 'node:path';
import { chromium } from 'playwright';

const root = new URL('..', import.meta.url).pathname;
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
const base = `http://127.0.0.1:${server.address().port}/tests/demo.html`;
await mkdir(join(root, 'tests/out'), { recursive: true });

const only = process.argv[2];
const presets = only ? [only] : ['snow-still', 'snow-light', 'snow-fresh', 'snow-powder', 'snow-wet', 'snow-blizzard', 'snow', 'hoa-mai', 'hoa-dao', 'mai-dao', 'leaves', 'confetti', 'hearts', 'custom'];
const sizes = [[1440, 900], [390, 844]];
const img = JSON.stringify([{ u: '/tests/fixtures/star.svg', w: 2 }, { u: '/tests/fixtures/bell.svg', w: 1 }]);
const browser = await chromium.launch({ args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
let failed = 0;
for (const preset of presets) {
	for (const [w, h] of sizes) {
		const page = await browser.newPage({ viewport: { width: w, height: h } });
		page.setDefaultTimeout(5000);
		const errors = [];
		page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));
		page.on('pageerror', (e) => errors.push(e.message));
		const extra = process.env.PXFE_JSON ? '&json=' + encodeURIComponent(process.env.PXFE_JSON) : '';
		await page.goto(`${base}?preset=${preset}&img=${encodeURIComponent(img)}${extra}`, { waitUntil: 'load', timeout: 10000 });
		await page.waitForTimeout(5000);
		const r = await page.evaluate(
			() =>
				new Promise((done) => {
					const e = window.PXFE && window.PXFE.engine;
					if (!e) return done({ kind: 'none' });
					const t = setTimeout(() => done({ kind: e.kind, count: e.count, px: -1 }), 3000);
					requestAnimationFrame(() => {
						const c = document.createElement('canvas');
						c.width = e.canvas.width;
						c.height = e.canvas.height;
						const x = c.getContext('2d');
						x.drawImage(e.canvas, 0, 0);
						const d = x.getImageData(0, 0, c.width, c.height).data;
						let px = 0;
						for (let i = 3; i < d.length; i += 4) if (d[i] > 8) px++;
						clearTimeout(t);
						done({ kind: e.kind, count: e.count, px, fps: window.pxfeFps });
					});
				})
		);
		await page.screenshot({ path: join(root, `tests/out/${preset}-${w}.png`) });
		const ok = r.kind !== 'none' && r.px > 0 && errors.length === 0;
		if (!ok) failed++;
		console.log(`${ok ? 'ok  ' : 'FAIL'} ${preset.padEnd(9)} ${w}x${h} ${r.kind} count=${r.count} fps=${r.fps} px=${r.px}${errors.length ? ' errors: ' + errors.join(' | ') : ''}`);
		await page.close();
	}
}
await browser.close();
server.close();
process.exit(failed ? 1 : 0);
