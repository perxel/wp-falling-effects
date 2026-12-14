// Smoke test in WordPress Playground. Starts Playground with the plugin and a
// test-only helper mu-plugin mounted, then checks in headless Chromium:
// (a) canvas on the home page, (b) zero bytes outside the window, (c) only /
// except targeting, (c2) who sees it, (d) reduced motion, (e) tuner + REST
// Save, (f) console errors, (g) long tasks, (h) uninstall.
// Run: perl -e 'alarm 600; exec @ARGV' node tests/smoke.mjs [checks, e.g. a,b,c]
// Every wait has its own timeout; the outside cap is the alarm above.
import { spawn } from 'node:child_process';
import { chromium } from 'playwright';

const PORT = 9400;
const H = `http://127.0.0.1:${PORT}`;
const root = new URL('..', import.meta.url).pathname;
const only = process.argv[2] ? process.argv[2].split(',') : null;
const want = (k) => !only || only.includes(k);
const results = [];
const log = (ok, name, extra = '') => {
	results.push(ok);
	console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}${extra ? ' - ' + extra : ''}`);
};

// Reuse a Playground already listening on the port (started by hand), or start one.
const running = await fetch(H, { redirect: 'manual', signal: AbortSignal.timeout(3000) }).then(() => true, () => false);
let pg = null;
const stop = () => {
	try {
		if (pg) process.kill(-pg.pid, 'SIGTERM');
	} catch (e) {}
};
if (!running) {
	pg = spawn(
		'npx',
		['-y', '@wp-playground/cli@latest', 'server', `--port=${PORT}`, `--mount=${root}:/wordpress/wp-content/plugins/perxel-falling-effects`, `--mount=${root}tests/playground:/wordpress/wp-content/mu-plugins`],
		{ stdio: ['ignore', 'pipe', 'pipe'], detached: true }
	);
	process.on('exit', stop);
	await new Promise((done, fail) => {
		const t = setTimeout(() => fail(new Error('Playground did not start in 240 s')), 240000);
		const on = (b) => /Ready!/.test(String(b)) && (clearTimeout(t), done());
		pg.stdout.on('data', on);
		pg.stderr.on('data', on);
	});
}

const browser = await chromium.launch({ args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
const errors = [];
const ctx = async (opts = {}) => {
	const c = await browser.newContext({ viewport: { width: 1440, height: 900 }, ...opts });
	c.setDefaultTimeout(5000);
	c.on('page', (p) => {
		p.on('pageerror', (e) => errors.push(p.url() + ' ' + e.message));
		p.on('console', (m) => m.type() === 'error' && !/favicon|status of 40[134]/.test(m.text()) && errors.push(p.url() + ' ' + m.text()));
	});
	return c;
};
const json = async (c, q) => {
	const p = await c.newPage();
	const r = await p.goto(`${H}/?${q}`, { timeout: 30000 });
	const body = await r.text();
	await p.close();
	try {
		return JSON.parse(body);
	} catch (e) {
		throw new Error(`helper ${q}: ${body.slice(0, 200)}`);
	}
};
const local = (d) => {
	const t = new Date(Date.now() + d * 3600e3);
	const p = (n) => String(n).padStart(2, '0');
	return `${t.getUTCFullYear()}-${p(t.getUTCMonth() + 1)}-${p(t.getUTCDate())} ${p(t.getUTCHours())}:${p(t.getUTCMinutes())}`;
};
// Playground's timezone is UTC, so local() hours from now are site times.
const base = { enabled: true, preset: 'snow', start: local(-24), end: local(24 * 10), where: 'all', pages: [], audience: 'everyone', edge: 0.4 };
const set = (c, s) => json(c, 'pxfe_test_set=' + encodeURIComponent(JSON.stringify({ ...base, ...s })));

// Visit a URL; report whether the loader is in the HTML and whether a canvas draws.
async function visit(c, url, wait = 2500) {
	const p = await c.newPage();
	const r = await p.goto(url, { timeout: 30000, waitUntil: 'load' });
	const html = await r.text();
	await p.waitForTimeout(wait);
	const px = await p.evaluate(
		() =>
			new Promise((done) => {
				const e = window.PXFE && window.PXFE.engine;
				if (!e) return done(0);
				const t = setTimeout(() => done(-1), 3000);
				requestAnimationFrame(() => {
					const c = document.createElement('canvas');
					c.width = e.canvas.width;
					c.height = e.canvas.height;
					const x = c.getContext('2d');
					x.drawImage(e.canvas, 0, 0);
					const d = x.getImageData(0, 0, c.width, c.height).data;
					let n = 0;
					for (let i = 3; i < d.length; i += 4) if (d[i] > 8) n++;
					clearTimeout(t);
					done(n);
				});
			})
	);
	return { p, html, has: /pxfeConfig|pxfe\.min\.js/.test(html), px };
}

try {
	const admin = await ctx();
	const act = await json(admin, 'pxfe_test_activate=1');
	log(act.ok, 'activate');
	const page = await json(admin, 'pxfe_test_page=Snow%20test');
	const anon = await ctx();

	if (want('a')) {
		await set(admin, {});
		const v = await visit(anon, `${H}/`);
		log(v.has && v.px > 0, '(a) canvas drawn on the home page', `px=${v.px}`);
		await v.p.close();
	}

	if (want('b')) {
		await set(admin, { start: local(24 * 5), end: local(24 * 10) });
		let v = await visit(anon, `${H}/`, 500);
		log(!v.has, '(b) zero bytes 5 days before the window');
		await v.p.close();
		await set(admin, { start: local(-24 * 10), end: local(-24 * 3) });
		v = await visit(anon, `${H}/`, 500);
		log(!v.has, '(b) zero bytes 3 days after the window');
		await v.p.close();
		await set(admin, { start: local(12), end: local(24 * 10) });
		v = await visit(anon, `${H}/`, 1500);
		log(v.has && v.px === 0, '(b) within the 1-day pad: loader printed, nothing drawn', `px=${v.px}`);
		await v.p.close();
	}

	if (want('c')) {
		await set(admin, { where: 'only', pages: [page.id] });
		let v = await visit(anon, `${H}/`, 300);
		const w = await visit(anon, page.url, 1500);
		log(!v.has && w.has && w.px > 0, '(c) only: chosen page yes, home no');
		await v.p.close();
		await w.p.close();
		await set(admin, { where: 'except', pages: [page.id] });
		v = await visit(anon, `${H}/`, 300);
		const x = await visit(anon, page.url, 300);
		log(v.has && !x.has, '(c) except: home yes, chosen page no');
		await v.p.close();
		await x.p.close();
		await set(admin, { where: 'only', pages: [0] });
		v = await visit(anon, `${H}/`, 300);
		const y = await visit(anon, page.url, 300);
		log(v.has && !y.has, '(c) only the front page (id 0)');
		await v.p.close();
		await y.p.close();
	}

	if (want('c2')) {
		await set(admin, { audience: 'logged-in' });
		let v = await visit(anon, `${H}/`, 300);
		log(!v.has, '(c2) logged-in: logged out gets no pxfe in the HTML');
		await v.p.close();
		await json(admin, 'pxfe_test_login=administrator');
		v = await visit(admin, `${H}/`);
		log(v.has && v.px > 0, '(c2) logged-in: logged-in admin gets the canvas', `px=${v.px}`);
		await v.p.close();
		const sub = await ctx();
		await json(sub, 'pxfe_test_login=subscriber');
		v = await visit(sub, `${H}/`, 300);
		log(v.has, '(c2) logged-in: a subscriber gets it too');
		await v.p.close();
		await set(admin, { audience: 'admins' });
		v = await visit(sub, `${H}/`, 300);
		log(!v.has, '(c2) admins: a subscriber gets none');
		await v.p.close();
		v = await visit(admin, `${H}/`, 300);
		log(v.has, '(c2) admins: an admin gets it');
		await v.p.close();
		await set(admin, { audience: 'users', audience_users: ['smoke_administrator'] });
		v = await visit(admin, `${H}/`, 300);
		const v2 = await visit(sub, `${H}/`, 300);
		const v3 = await visit(anon, `${H}/`, 300);
		log(v.has && !v2.has && !v3.has, '(c2) chosen users: only the listed user gets it');
		await v.p.close();
		await v2.p.close();
		await v3.p.close();
		await sub.close();
	}

	if (want('d')) {
		await set(admin, {});
		const rm = await ctx({ reducedMotion: 'reduce' });
		let v = await visit(rm, `${H}/`, 1000);
		log(v.has && v.px === 0, '(d) reduced motion (off): no canvas');
		await v.p.close();
		await set(admin, { reduced_motion: 'fewer' });
		v = await visit(rm, `${H}/`, 1500);
		log(v.px > 0, '(d) reduced motion (fewer): fewer and slower, still drawn');
		await v.p.close();
		await rm.close();
	}

	if (want('e')) {
		await set(admin, {});
		await json(admin, 'pxfe_test_login=administrator');
		// The admin bar's "Falling Effects > Open live tuner" link opens the panel.
		const home = await visit(admin, `${H}/`, 1500);
		const link = await home.p.locator('#wp-admin-bar-pxfe-tune a').getAttribute('href').catch(() => null);
		log(!!link && /pxfe-tune/.test(link), '(e) admin bar link to the live tuner', String(link));
		// The admin bar menu: a preset and a tick save and come back.
		const presetHref = await home.p.locator('#wp-admin-bar-pxfe-p-snow-still a').getAttribute('href');
		await home.p.goto(new URL(presetHref, H).href, { timeout: 20000 });
		const settleHref = await home.p.locator('#wp-admin-bar-pxfe-t-settle a').getAttribute('href');
		await home.p.goto(new URL(settleHref, H).href, { timeout: 20000 });
		const afterBar = await json(admin, 'pxfe_test_get=1');
		const title = await home.p.locator('#wp-admin-bar-pxfe > .ab-item').textContent();
		log(afterBar.preset === 'snow-still' && afterBar.settle === true && afterBar.wind === 0 && new URL(home.p.url()).pathname === '/', '(e) admin bar preset + Settle tick save and come back', `${afterBar.preset} settle=${afterBar.settle} wind=${afterBar.wind} title="${title.trim()}" at ${home.p.url()}`);
		// Who sees it + Turns off, from the admin bar.
		const go = async (sel) => home.p.goto(new URL(await home.p.locator(sel).getAttribute('href'), H).href, { timeout: 20000 });
		await go('#wp-admin-bar-pxfe-w-admins a');
		const w1 = await json(admin, 'pxfe_test_get=1');
		const userHref = await home.p.locator('#wp-admin-bar-pxfe-w-users .ab-submenu a', { hasText: 'smoke_administrator' }).first().getAttribute('href');
		await home.p.goto(new URL(userHref, H).href, { timeout: 20000 });
		const w2 = await json(admin, 'pxfe_test_get=1');
		const endUrl = await home.p.locator('#wp-admin-bar-pxfe-end-pick input').getAttribute('data-url');
		await home.p.goto(new URL(endUrl + '2030-01-31', H).href, { timeout: 20000 });
		const w3 = await json(admin, 'pxfe_test_get=1');
		const endTitle = (await home.p.locator('#wp-admin-bar-pxfe-end > .ab-item').textContent()).trim();
		await go('#wp-admin-bar-pxfe-end-none a');
		const w4 = await json(admin, 'pxfe_test_get=1');
		await go('#wp-admin-bar-pxfe-w-everyone a');
		log(w1.audience === 'admins' && w2.audience === 'users' && w2.audience_users.join() === 'smoke_administrator' && w3.end === '2030-01-31 23:59' && endTitle === 'Turns off: 2030 Jan 31' && w4.end === '', '(e) admin bar: who sees it, a chosen user, the end date', `${w1.audience} / ${w2.audience}:${w2.audience_users} / ${w3.end} "${endTitle}" / "${w4.end}"`);
		await home.p.close();
		const v = await visit(admin, link ? new URL(link, H).href : `${H}/?pxfe-tune`, 2500);
		const panel = await v.p.locator('.lil-gui').count();
		log(panel > 0, '(e) tuner panel for an admin with ?pxfe-tune');
		const save = await v.p.evaluate(async () => {
			const t = window.pxfeTuner;
			const post = (nonce, body) =>
				fetch(t.rest, { method: 'POST', credentials: 'same-origin', headers: { 'content-type': 'application/json', ...(nonce ? { 'X-WP-Nonce': nonce } : {}) }, body: JSON.stringify(body) }).then((r) => r.status);
			return { ok: await post(t.nonce, { settings: { seed: 4242 } }), none: await post('', { settings: { seed: 1 } }) };
		});
		const after = await json(admin, 'pxfe_test_get=1');
		log(save.ok === 200 && after.seed === 4242, '(e) Save through REST with a nonce', `status ${save.ok}, seed ${after.seed}`);
		log(save.none === 401 || save.none === 403, '(e) Save without a nonce is refused', `status ${save.none}`);
		// The tuner's own Save button.
		await v.p.evaluate(() => window.pxfeTuner.generate());
		const [resp] = await Promise.all([v.p.waitForResponse((r) => r.url().includes('pxfe/v1/settings') && r.request().method() === 'POST', { timeout: 8000 }), v.p.evaluate(() => window.pxfeTuner.save())]);
		const after2 = await json(admin, 'pxfe_test_get=1');
		log(resp.status() === 200 && after2.seed !== 4242, '(e) Generate + Save button round trip', `seed ${after2.seed}`);
		// "Hide fine-tuning panel" in the admin bar: the panel is gone on the next page too.
		const hideHref = await v.p.locator('#wp-admin-bar-pxfe-tune a').getAttribute('href');
		await v.p.goto(new URL(hideHref, H).href, { timeout: 20000 });
		await v.p.goto(`${H}/`, { timeout: 20000 });
		await v.p.waitForTimeout(1500);
		log((await v.p.locator('.lil-gui').count()) === 0 && /pxfe-tune=0/.test(hideHref), '(e) admin bar hides the panel for good', hideHref);
		await v.p.close();
		const sub = await ctx();
		await json(sub, 'pxfe_test_login=subscriber');
		const s = await visit(sub, `${H}/?pxfe-tune`, 1000);
		const subPanel = await s.p.locator('.lil-gui').count();
		const nonce = await s.p.evaluate(() => (window.wpApiSettings && window.wpApiSettings.nonce) || '');
		const subStatus = await s.p.evaluate(
			async (n) => (await fetch('/?rest_route=/pxfe/v1/settings', { method: 'POST', credentials: 'same-origin', headers: { 'content-type': 'application/json', 'X-WP-Nonce': n }, body: '{"settings":{}}' })).status,
			nonce
		);
		log(subPanel === 0 && !/pxfe-tuner/.test(s.html) && !/wp-admin-bar-pxfe/.test(s.html), '(e) no tuner and no admin bar link for a subscriber');
		log(subStatus === 401 || subStatus === 403, '(e) a subscriber gets 401/403 from the REST route', `status ${subStatus}`);
		await s.p.close();
		await sub.close();
		const a = await visit(anon, `${H}/?pxfe-tune`, 300);
		log(!/pxfe-tuner/.test(a.html), '(e) no tuner for a visitor');
		await a.p.close();
	}

	if (want('i')) {
		// The settings page owns only its own fields: saving it must leave the
		// admin bar's and the panel's settings alone.
		await set(admin, { density: 90, audience: 'admins', interaction: 'melt', settle: true, enabled: true, phone_density: 1, yearly: false, tet: false });
		await json(admin, 'pxfe_test_login=administrator');
		const p = await admin.newPage();
		await p.goto(`${H}/wp-admin/options-general.php?page=pxfe`, { timeout: 30000 });
		const hidden = await p.locator('input[name="pxfe[density]"], select[name="pxfe[audience]"], select[name="pxfe[preset]"], select[name="pxfe[interaction]"]').count();
		const tetRow = await p.locator('input[name="pxfe[tet_before]"]').isVisible();
		await p.fill('input[name="pxfe[phone_density]"]', '0.5');
		await p.selectOption('select[name="pxfe[repeat]"]', 'tet');
		const tetShown = await p.locator('input[name="pxfe[tet_before]"]').isVisible();
		await Promise.all([p.waitForNavigation({ timeout: 15000 }), p.click('#pxfe-save')]);
		const after = await json(admin, 'pxfe_test_get=1');
		const notice = await p.locator('text=Settings saved.').count();
		log(hidden === 0, '(i) no admin-bar or panel setting on the page', `${hidden} found`);
		log(!tetRow && tetShown, '(i) Tết days show only with "Every Tết"');
		log(after.phone_density === 0.5 && after.tet === true && after.yearly === false && notice > 0, '(i) admin screen saves its own fields', `phone ${after.phone_density}, tet ${after.tet}`);
		log(after.density === 90 && after.audience === 'admins' && after.interaction === 'melt' && after.settle === true && after.enabled === true, '(i) saving leaves the other settings alone', `density ${after.density}, audience ${after.audience}, cursor ${after.interaction}, settle ${after.settle}`);
		await p.screenshot({ path: root + 'tests/out/admin.png', fullPage: true });
		await p.close();
		await set(admin, {});
	}

	if (want('g')) {
		await set(admin, {});
		const c = await ctx();
		await c.addInitScript(() => {
			window.__lt = 0;
			try {
				new PerformanceObserver((l) => l.getEntries().forEach((e) => (window.__lt += Math.max(0, e.duration - 50)))).observe({ type: 'longtask', buffered: true });
			} catch (e) {}
		});
		const v = await visit(c, `${H}/`, 5000);
		const tbt = await v.p.evaluate(() => window.__lt);
		const n = await v.p.evaluate(() => window.PXFE.engine.count);
		log(tbt < 100, '(g) blocking time over 5 s', `${Math.round(tbt)} ms (count ${n})`);
		await v.p.close();
		await c.close();
	}

	if (want('f')) {
		log(errors.length === 0, '(f) no console errors', errors.join(' | ').slice(0, 500));
	}

	if (want('h')) {
		const u = await json(admin, 'pxfe_test_uninstall=1');
		log(u.option === null || u.option === false, '(h) uninstall removes the option');
	}
} catch (e) {
	log(false, 'run', e.message);
} finally {
	await browser.close();
	stop();
}
const failed = results.filter((x) => !x).length;
console.log(failed ? `${failed} failed` : 'all passed');
process.exit(failed ? 1 : 0);
