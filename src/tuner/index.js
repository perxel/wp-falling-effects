// Live tuner, admins only (the server never prints it for anyone else).
// Opened by `?pxfe-tune` or the admin bar's "Open live tuner"; it then stays
// open on every page of this browser session (a session cookie the server
// reads) until "Close tuner". Unsaved changes travel too (sessionStorage), so
// a look can be checked on several pages before Save.
// A lil-gui panel: the few controls most people need up front, the rest under
// "Advanced". Every change goes straight to the running engine; Save POSTs to
// the REST route with the REST nonce. Reads window.pxfeTuner:
// { rest, gen, nonce, saved, schema, presets, images, i18n }.

const T = window.pxfeTuner;
const COOKIE = 'pxfe_tune';
const DRAFT = 'pxfe-tune-draft';
const HIDDEN = 'pxfe-tune-hidden';

const store = {
	get(k) {
		try {
			return window.sessionStorage.getItem(k);
		} catch (e) {
			return null;
		}
	},
	set(k, v) {
		try {
			if (v === null) window.sessionStorage.removeItem(k);
			else window.sessionStorage.setItem(k, v);
		} catch (e) {
			// Storage off (private mode): the panel still works on this page.
		}
	},
};
const setCookie = (on) => {
	document.cookie = COOKIE + '=' + (on ? '1' : '') + '; path=/; SameSite=Lax' + (on ? '' : '; max-age=0') + (location.protocol === 'https:' ? '; Secure' : '');
};
const clone = (o) => JSON.parse(JSON.stringify(o));

function start(engine) {
	const GUI = window.lil && window.lil.GUI;
	if (!T || !GUI) return;
	const i = T.i18n;
	const sc = T.schema;
	const keys = Object.keys(sc);
	const pick = (o) => JSON.stringify(keys.map((k) => o[k]));
	let saved = clone(T.saved);
	const s = clone(engine.settings);

	// Stay open on the next pages; drop the flag from the address bar.
	setCookie(true);
	if (/[?&]pxfe-tune/.test(location.search)) {
		const u = new URL(location.href);
		u.searchParams.delete('pxfe-tune');
		history.replaceState(history.state, '', u.toString());
	}

	const gui = new GUI({ title: i.title, width: 300 });
	gui.domElement.style.zIndex = 2147483000;
	// Below the WordPress admin bar, not over it.
	const bar = document.getElementById('wpadminbar');
	if (bar && getComputedStyle(bar).position === 'fixed') gui.domElement.style.top = bar.offsetHeight + 'px';
	gui.domElement.classList.add('pxfe-tuner');
	const ctrls = [];
	const hint = (c, text) => {
		if (text) c.domElement.title = text;
		return c;
	};

	// Unsaved changes: marked on the panel and kept for the next page.
	const status = { text: '' };
	let statusCtrl;
	const say = (t) => {
		status.text = t;
		if (statusCtrl) statusCtrl.updateDisplay();
	};
	const dirty = () => pick(s) !== pick(saved);
	const mark = () => {
		const d = dirty();
		gui.title(d ? i.title + ' · ' + i.unsaved : i.title);
		saveCtrl.name(d ? '● ' + i.save : i.save);
		store.set(DRAFT, d ? JSON.stringify({ base: pick(saved), s }) : null);
	};

	// Apply everything; load the custom images first when the preset needs them.
	const all = () => {
		if (s.preset === 'custom' && window.PXFE.loadImages) window.PXFE.loadImages(T.images).then((imgs) => engine.update({ ...s }, imgs));
		else engine.update({ ...s });
	};
	const push = (list) => {
		const part = {};
		for (const k of list) part[k] = s[k];
		engine.update(part);
		mark();
	};
	const num = (folder, key, step) => {
		const f = sc[key];
		const st = step || (f.type === 'int' ? 1 : (f.max - f.min) / 200);
		const c = folder.add(s, key, f.min, f.max, st).name(i[key]).decimals(st >= 1 ? 0 : st >= 0.1 ? 1 : 2);
		c.onChange(() => push([key]));
		hint(c, i['hint_' + key]);
		ctrls.push(c);
		return c;
	};

	// Colours as a flat object of { c0..c3 } for lil-gui.
	const col = {};
	const syncColors = () => {
		Object.keys(col).forEach((k) => delete col[k]);
		s.colors.forEach((c, n) => (col['c' + n] = c.c));
	};

	// One "Size" slider moves both ends and keeps their ratio.
	const size = { v: s.size_max };
	const syncSize = () => (size.v = s.size_max);

	// --- Up front ---
	// Effect, cursor and settle are set in the admin bar's ❄ menu, not here.
	let colorCtrls = [];
	const colorAnchor = gui.addFolder('').hide(); // marks where the colours go
	const buildColors = () => {
		colorCtrls.forEach((c) => c.destroy());
		colorCtrls = Object.keys(col).map((k, n) =>
			hint(
				gui
					.addColor(col, k)
					.name(Object.keys(col).length > 1 ? i.colour + ' ' + (n + 1) : i.colour)
					.onChange((v) => {
						s.colors[n].c = v;
						push(['colors']);
					}),
				i.hint_colour
			)
		);
		// Keep the colours right under the preset.
		colorCtrls.slice().reverse().forEach((c) => colorAnchor.domElement.after(c.domElement));
	};
	num(gui, 'density', 1);
	const sizeCtrl = hint(gui.add(size, 'v', sc.size_max.min, sc.size_max.max, 0.5).name(i.size).decimals(1), i.hint_size);
	sizeCtrl.onChange((v) => {
		const r = s.size_max > 0 ? s.size_min / s.size_max : 0.3;
		s.size_max = v;
		s.size_min = Math.max(sc.size_min.min, Math.min(sc.size_min.max, Math.round(v * r * 2) / 2));
		push(['size_min', 'size_max']);
		refresh();
	});
	num(gui, 'speed', 1);
	num(gui, 'wind', 1);
	num(gui, 'edge', 0.01).name(i.outline);

	// --- Advanced ---
	const adv = gui.addFolder(i.advanced).close();
	ctrls.push(hint(adv.addColor(s, 'edge_color').name(i.edge_color).onChange(() => push(['edge_color'])), i.hint_edge_color));
	num(adv, 'crystals', 0.01);
	num(adv, 'size_min', 0.5);
	num(adv, 'size_max', 0.5);
	num(adv, 'opacity_min', 0.01);
	num(adv, 'opacity_max', 0.01);
	num(adv, 'depth', 0.01);
	num(adv, 'soft_near', 0.01);
	num(adv, 'max_count', 10);
	num(adv, 'gusts', 0.01);
	num(adv, 'sway', 0.5);
	num(adv, 'sway_freq', 0.01);
	num(adv, 'tumble', 0.01);
	num(adv, 'tumble_speed', 0.05);
	num(adv, 'spin', 0.05);
	num(adv, 'streak', 0.01);
	num(adv, 'settle_height', 1);
	num(adv, 'melt', 0.01);
	num(adv, 'radius', 1);

	const refresh = () => {
		ctrls.forEach((c) => c.updateDisplay());
		syncSize();
		sizeCtrl.updateDisplay();
	};
	const syncAll = () => {
		syncColors();
		buildColors();
		refresh();
	};

	const showButton = () => {
		const b = document.createElement('button');
		b.type = 'button';
		b.textContent = '❄';
		b.title = i.show;
		b.setAttribute('aria-label', i.show);
		b.style.cssText = 'position:fixed;top:' + ((bar ? bar.offsetHeight : 0) + 8) + 'px;right:8px;z-index:2147483000;width:32px;height:32px;border:0;border-radius:4px;background:#1f1f1f;color:#fff;cursor:pointer;opacity:.6;font-size:16px';
		b.addEventListener('click', () => {
			gui.show();
			store.set(HIDDEN, null);
			b.remove();
		});
		document.body.appendChild(b);
	};

	const actions = {
		generate: () => {
			say(i.working);
			return fetch(T.gen, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'content-type': 'application/json', 'X-WP-Nonce': T.nonce },
				body: JSON.stringify({ settings: s, locked: [] }),
			})
				.then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
				.then((d) => {
					Object.assign(s, d.settings);
					refresh();
					engine.update({ ...s });
					mark();
					say(i.generated + ' #' + s.seed);
				})
				.catch((e) => say(i.error + ' ' + e));
		},
		save: () => {
			say(i.working);
			return fetch(T.rest, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'content-type': 'application/json', 'X-WP-Nonce': T.nonce },
				body: JSON.stringify({ settings: s }),
			})
				.then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
				.then((d) => {
					saved = d.settings;
					mark();
					say(i.saved);
				})
				.catch((e) => say(i.error + ' ' + e));
		},
		reset: () => {
			Object.assign(s, clone(saved));
			syncAll();
			all();
			mark();
			say(i.reset);
		},
		export: () => {
			const json = JSON.stringify(s, null, 2);
			const done = () => say(i.copied);
			if (navigator.clipboard) navigator.clipboard.writeText(json).then(done, () => window.prompt(i.export, json));
			else window.prompt(i.export, json);
		},
		hide: () => {
			gui.hide();
			store.set(HIDDEN, '1');
			showButton();
		},
		close: () => {
			// Back to the saved look, panel gone, not reopened on the next page.
			setCookie(false);
			store.set(DRAFT, null);
			store.set(HIDDEN, null);
			if (dirty()) {
				Object.assign(s, clone(saved));
				all();
			}
			gui.destroy();
		},
	};
	hint(gui.add(actions, 'generate').name(i.generate), i.hint_generate);
	const saveCtrl = hint(gui.add(actions, 'save').name(i.save), i.hint_save);
	hint(gui.add(actions, 'reset').name(i.reset_btn), i.hint_reset);
	hint(gui.add(actions, 'hide').name(i.hide), i.hint_hide);
	hint(gui.add(actions, 'close').name(i.close), i.hint_close);
	hint(adv.add(actions, 'export').name(i.export), i.hint_export);
	statusCtrl = gui.add(status, 'text').name(i.status).disable();

	// Unsaved changes from the previous page, if they were made on this saved look.
	syncColors();
	buildColors();
	let restored = false;
	try {
		const d = JSON.parse(store.get(DRAFT) || 'null');
		if (d && d.base === pick(saved) && d.s) {
			Object.assign(s, d.s);
			restored = true;
		} else store.set(DRAFT, null);
	} catch (e) {
		store.set(DRAFT, null);
	}
	if (restored) {
		syncAll();
		all();
	}
	mark();
	if (restored) say(i.restored);
	else if (window.PXFE.blocked) say(i.preview);
	if (store.get(HIDDEN)) {
		gui.hide();
		showButton();
	}

	T.generate = actions.generate;
	T.save = actions.save;
	T.close = actions.close;
	T.gui = gui;
}

const go = () => {
	const p = window.PXFE;
	if (p && p.engine) start(p.engine);
	else document.addEventListener('pxfe:ready', (e) => start(e.detail), { once: true });
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go);
else go();
