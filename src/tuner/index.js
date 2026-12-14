// Live tuner: `?pxfe-tune` on any page, admins only (the server never prints
// it for anyone else). A lil-gui panel bound to a live copy of the settings;
// every change goes straight to the running engine. Save POSTs to the REST
// route with the REST nonce. Reads window.pxfeTuner (printed by the plugin):
// { rest, gen, nonce, saved, schema, presets, admin, i18n }.

const T = window.pxfeTuner;

function start(engine) {
	const GUI = window.lil && window.lil.GUI;
	if (!T || !GUI) return;
	const i = T.i18n;
	const sc = T.schema;
	let saved = JSON.parse(JSON.stringify(T.saved));
	const s = JSON.parse(JSON.stringify(engine.settings));
	const locks = { look: false, motion: false };
	const gui = new GUI({ title: i.title, width: 300 });
	gui.domElement.style.zIndex = 2147483000;
	gui.domElement.classList.add('pxfe-tuner');
	const ctrls = [];

	// Apply everything; load the custom images first when the preset needs them.
	const all = () => {
		if (s.preset === 'custom' && window.PXFE.loadImages) window.PXFE.loadImages(T.images).then((imgs) => engine.update({ ...s }, imgs));
		else engine.update({ ...s });
	};
	const push = (keys) => {
		const part = {};
		for (const k of keys) part[k] = s[k];
		engine.update(part);
	};
	const num = (folder, key, label, step) => {
		const f = sc[key];
		const c = folder.add(s, key, f.min, f.max, step || (f.type === 'int' ? 1 : (f.max - f.min) / 200)).name(label);
		c.onChange(() => push([key]));
		ctrls.push(c);
		return c;
	};

	// Colours as a flat object of { c0..c3 } for lil-gui.
	const col = {};
	const syncColors = () => {
		Object.keys(col).forEach((k) => delete col[k]);
		s.colors.forEach((c, n) => (col['c' + n] = c.c));
	};
	syncColors();

	const status = { text: '' };
	const say = (t) => {
		status.text = t;
		statusCtrl.updateDisplay();
	};

	const look = gui.addFolder(i.look);
	const presetCtrl = look.add(s, 'preset', sc.preset.options).name(i.preset);
	presetCtrl.onChange((p) => {
		Object.assign(s, JSON.parse(JSON.stringify(T.presets[p].base)));
		syncColors();
		buildColors();
		refresh();
		all();
	});
	let colorCtrls = [];
	const buildColors = () => {
		colorCtrls.forEach((c) => c.destroy());
		colorCtrls = Object.keys(col).map((k, n) =>
			look
				.addColor(col, k)
				.name(i.colour + ' ' + (n + 1))
				.onChange((v) => {
					s.colors[n].c = v;
					push(['colors']);
				})
		);
	};
	buildColors();
	look.addColor(s, 'edge_color').name(i.edge_color).onChange(() => push(['edge_color']));
	num(look, 'edge', i.edge, 0.01);
	num(look, 'crystals', i.crystals, 0.01);
	num(look, 'size_min', i.size_min, 0.5);
	num(look, 'size_max', i.size_max, 0.5);
	num(look, 'opacity_min', i.opacity_min, 0.01);
	num(look, 'opacity_max', i.opacity_max, 0.01);
	num(look, 'depth', i.depth, 0.01);
	num(look, 'soft_near', i.soft_near, 0.01);
	look.add(locks, 'look').name(i.lock);

	const motion = gui.addFolder(i.motion);
	num(motion, 'density', i.density, 1);
	num(motion, 'max_count', i.max_count, 10);
	num(motion, 'speed', i.speed, 1);
	num(motion, 'wind', i.wind, 1);
	num(motion, 'gusts', i.gusts, 0.01);
	num(motion, 'sway', i.sway, 0.5);
	num(motion, 'sway_freq', i.sway_freq, 0.01);
	num(motion, 'tumble', i.tumble, 0.01);
	num(motion, 'tumble_speed', i.tumble_speed, 0.05);
	num(motion, 'spin', i.spin, 0.05);
	motion.add(locks, 'motion').name(i.lock);

	const inter = gui.addFolder(i.interaction).close();
	ctrls.push(inter.add(s, 'interaction', sc.interaction.options).name(i.interaction).onChange(() => push(['interaction'])));
	num(inter, 'radius', i.radius, 1);
	ctrls.push(inter.add(s, 'z_index').name(i.z_index).onFinishChange(() => push(['z_index'])));

	const perf = gui.addFolder(i.performance).close();
	num(perf, 'dpr_cap', i.dpr_cap, 0.05);
	ctrls.push(perf.add(s, 'auto_lower').name(i.auto_lower).onChange(() => push(['auto_lower'])));

	const refresh = () => {
		ctrls.forEach((c) => c.updateDisplay());
		presetCtrl.updateDisplay();
	};

	const actions = {
		generate: () => {
			say(i.working);
			const locked = Object.keys(locks).filter((k) => locks[k]);
			return fetch(T.gen, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'content-type': 'application/json', 'X-WP-Nonce': T.nonce },
				body: JSON.stringify({ settings: s, locked }),
			})
				.then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
				.then((d) => {
					Object.assign(s, d.settings);
					refresh();
					engine.update({ ...s });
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
					say(i.saved);
				})
				.catch((e) => say(i.error + ' ' + e));
		},
		reset: () => {
			Object.assign(s, JSON.parse(JSON.stringify(saved)));
			syncColors();
			buildColors();
			refresh();
			all();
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
			const b = document.createElement('button');
			b.type = 'button';
			b.textContent = '❄';
			b.setAttribute('aria-label', i.show);
			b.style.cssText = 'position:fixed;top:8px;right:8px;z-index:2147483000;width:28px;height:28px;border:0;border-radius:4px;background:#1f1f1f;color:#fff;cursor:pointer;opacity:.4';
			b.addEventListener('click', () => {
				gui.show();
				b.remove();
			});
			document.body.appendChild(b);
		},
	};
	gui.add(actions, 'generate').name(i.generate);
	gui.add(actions, 'save').name(i.save);
	gui.add(actions, 'reset').name(i.reset_btn);
	gui.add(actions, 'export').name(i.export);
	gui.add(actions, 'hide').name(i.hide);
	const statusCtrl = gui.add(status, 'text').name(i.status).disable();
	if (window.PXFE.blocked) say(i.preview);

	T.generate = actions.generate;
	T.save = actions.save;
	T.gui = gui;
}

const go = () => {
	const p = window.PXFE;
	if (p && p.engine) start(p.engine);
	else document.addEventListener('pxfe:ready', (e) => start(e.detail), { once: true });
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go);
else go();
