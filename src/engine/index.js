// Loader + engine. Reads window.pxfeConfig (printed inline by the plugin):
// { s: settings, from, to (UTC ms or null), img: [{ u, w }], tune: bool, i18n }.
import { build as buildAtlas, buildIdle } from './atlas.js';
import { build as buildParticles, count } from './particles.js';
import { create as createGL } from './gl.js';
import { create as create2D, MAX_2D } from './canvas2d.js';
import { hex } from './rng.js';
import { createPile } from './pile.js';
import { createInteract } from './interact.js';

// Cursor modes, as numbers for the shader.
const MODES = { push: 1, melt: 2, vanish: 3, swirl: 4 };
const ATLAS_KEYS = ['preset', 'seed', 'crystals', 'images'];
const INSTANCE_KEYS = ['colors', 'density', 'max_count', 'phone_density'];

function engine(cfg, images, first) {
	let s = { ...cfg.s };
	const canvas = document.createElement('canvas');
	canvas.setAttribute('aria-hidden', 'true');
	canvas.className = 'pxfe-canvas';
	canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;display:block;z-index:' + s.z_index;
	document.body.appendChild(canvas);
	const pile = createPile();
	document.body.appendChild(pile.el);

	const r = createGL(canvas) || create2D(canvas);
	if (!r) {
		canvas.remove();
		return null;
	}

	let sprites = [];
	let n = 0;
	let drawN = 0;
	let raf = 0;
	let last = 0;
	let w = 0;
	let h = 0;
	const acc = { fall: 0, wind: 0, sway: 0, tumble: 0, spin: 0, t: 0 };
	const fps = { frames: 0, time: 0, cuts: 0 };
	const ptr = [-1e4, -1e4];
	const pv = [0, 0]; // pointer velocity, px/s
	let lastMove = 0;
	let data = null;
	const touch = createInteract();
	const reduced = cfg.reduced;

	const eff = () => (reduced ? { ...s, density: s.density * 0.3, speed: s.speed * 0.5 } : s);

	const atlas = (pre) => {
		const a = pre || buildAtlas(s, images);
		sprites = a.sprites;
		r.atlas(a.data);
	};
	const instances = () => {
		n = count(eff(), w, h);
		if (r.kind === '2d') n = Math.min(n, MAX_2D);
		drawN = n;
		fps.frames = fps.time = fps.cuts = 0;
		data = buildParticles(s, sprites, n);
		r.instances(data);
		if (r.dynamic) r.dynamic(touch.reset(n), true);
	};
	const size = () => {
		w = window.innerWidth;
		h = window.innerHeight;
		const dpr = Math.min(window.devicePixelRatio || 1, s.dpr_cap);
		canvas.width = Math.round(w * dpr);
		canvas.height = Math.round(h * dpr);
	};

	const tick = (now) => {
		raf = requestAnimationFrame(tick);
		const dt = last ? Math.min((now - last) / 1000, 0.1) : 0;
		last = now;
		const e = eff();
		acc.t += dt;
		const t = acc.t;
		const gust = e.gusts * (Math.abs(e.wind) + 15) * (Math.sin(t * 0.21) + 0.6 * Math.sin(t * 0.53 + 1) + 0.3 * Math.sin(t * 1.3 + 2));
		acc.fall += e.speed * dt;
		acc.wind += (e.wind + gust) * dt;
		acc.sway += e.sway_freq * dt;
		acc.tumble += e.tumble_speed * dt;
		acc.spin += e.spin * dt;
		pile.frame(dt, e, t);
		// The pointer's speed fades when it stops moving.
		const fade = Math.exp(-12 * dt);
		pv[0] *= fade;
		pv[1] *= fade;
		const uv = {
				uRes: [w, h],
				uFall: acc.fall,
				uWind: acc.wind,
				uSwayT: acc.sway,
				uTumbleT: acc.tumble,
				uSpinT: acc.spin,
				uSizeMin: e.size_min,
				uSizeMax: e.size_max,
				uOpMin: e.opacity_min,
				uOpMax: e.opacity_max,
				uDepth: e.depth,
				uSoft: e.soft_near,
				uSway: e.sway,
				uTumble: e.tumble,
				uEdgeC: hex(e.edge_color),
				uEdge: e.edge,
				uVel: [e.wind + gust, e.speed],
				uStreak: e.streak || 0,
			};
		if (r.dynamic && data) {
			const dd = touch.step(dt, data, MODES[e.interaction] || 0, e.radius, uv, ptr, pv);
			if (dd) r.dynamic(dd);
		}
		r.frame(uv, drawN);
		// Polite: if the first ~90 frames run under 45 fps, halve the count (twice at most).
		if (s.auto_lower && fps.cuts < 2 && dt) {
			fps.frames++;
			fps.time += dt;
			if (fps.frames >= 90) {
				if (fps.frames / fps.time < 45 && drawN > 60) {
					drawN = Math.max(60, drawN >> 1);
					fps.cuts++;
				} else {
					fps.cuts = 2;
				}
				fps.frames = fps.time = 0;
			}
		}
	};

	const api = {
		canvas,
		get kind() {
			return r.kind;
		},
		touched: () => touch.stats(),
		get count() {
			return drawN;
		},
		get settings() {
			return s;
		},
		start() {
			pile.hide(false);
			if (!raf) {
				last = 0;
				raf = requestAnimationFrame(tick);
			}
		},
		stop() {
			pile.hide(true);
			cancelAnimationFrame(raf);
			raf = 0;
		},
		// Apply new settings: uniforms only, or rebuild the atlas / instances when needed.
		update(next, imgs) {
			const prev = s;
			s = { ...s, ...next };
			if (imgs) images = imgs;
			const changed = (keys) => keys.some((k) => JSON.stringify(prev[k]) !== JSON.stringify(s[k]));
			canvas.style.zIndex = s.z_index;
			if (imgs || changed(ATLAS_KEYS)) {
				atlas();
				instances();
			} else if (changed(INSTANCE_KEYS)) {
				instances();
			}
			if (prev.dpr_cap !== s.dpr_cap) size();
		},
		destroy() {
			api.stop();
			canvas.remove();
			pile.destroy();
		},
	};

	size();
	atlas(first);
	instances();

	let rt;
	window.addEventListener('resize', () => {
		clearTimeout(rt);
		rt = setTimeout(() => {
			const before = count(eff(), w, h);
			size();
			if (count(eff(), w, h) !== before) instances();
		}, 150);
	});
	window.addEventListener(
		'pointermove',
		(ev) => {
			const t = performance.now();
			const gap = (t - lastMove) / 1000;
			if (lastMove && gap > 0 && gap < 0.1) {
				pv[0] = pv[0] * 0.5 + ((ev.clientX - ptr[0]) / gap) * 0.5;
				pv[1] = pv[1] * 0.5 + ((ev.clientY - ptr[1]) / gap) * 0.5;
			}
			lastMove = t;
			ptr[0] = ev.clientX;
			ptr[1] = ev.clientY;
		},
		{ passive: true }
	);
	document.addEventListener('visibilitychange', () => (document.hidden ? api.stop() : api.start()));
	canvas.addEventListener('webglcontextlost', () => api.destroy());

	return api;
}

const loadImages = (list) =>
	Promise.all(
		(list || []).map(
			(it) =>
				new Promise((done) => {
					const img = new Image();
					const t = setTimeout(() => done(null), 5000);
					img.onload = () => {
						clearTimeout(t);
						img.w = it.w;
						done(img);
					};
					img.onerror = () => {
						clearTimeout(t);
						done(null);
					};
					img.src = it.u;
				})
		)
	).then((a) => a.filter(Boolean));

function toggle(cfg, on, off) {
	const KEY = 'pxfe-off';
	const b = document.createElement('button');
	const pos = cfg.s.toggle_corner.split('-');
	b.type = 'button';
	b.className = 'pxfe-toggle';
	b.style.cssText = 'position:fixed;' + pos[0] + ':12px;' + pos[1] + ':12px;z-index:' + (cfg.s.z_index + 1) + ';width:36px;height:36px;border-radius:50%;border:1px solid rgba(0,0,0,.2);background:rgba(255,255,255,.85);color:#333;font:18px/1 sans-serif;cursor:pointer;padding:0';
	const set = (isOff) => {
		b.textContent = isOff ? '❄' : '✕';
		b.setAttribute('aria-pressed', String(!isOff));
		b.setAttribute('aria-label', isOff ? cfg.i18n.on : cfg.i18n.off);
		b.title = b.getAttribute('aria-label');
	};
	let isOff = false;
	try {
		isOff = localStorage.getItem(KEY) === '1';
	} catch (e) {}
	set(isOff);
	b.addEventListener('click', () => {
		isOff = !isOff;
		try {
			localStorage.setItem(KEY, isOff ? '1' : '0');
		} catch (e) {}
		set(isOff);
		isOff ? off() : on();
	});
	document.body.appendChild(b);
	return isOff;
}

function boot() {
	const cfg = window.pxfeConfig;
	if (!cfg || !cfg.s || window.PXFE) return;
	const s = cfg.s;
	const now = Date.now();
	const inWindow = (!cfg.from || now >= cfg.from) && (!cfg.to || now <= cfg.to);
	const rm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	cfg.reduced = rm && s.reduced_motion === 'fewer';
	const blocked = !s.enabled || !inWindow || (rm && s.reduced_motion === 'off') || (s.hide_phones && window.innerWidth < 768);
	window.PXFE = { cfg, blocked, engine: null };
	if (blocked && !cfg.tune) return;

	// After the page has loaded, in idle time: images, then the shapes in small slices.
	const afterLoad = new Promise((done) => (document.readyState === 'complete' ? done() : window.addEventListener('load', () => done(), { once: true })));
	afterLoad
		.then(() => loadImages(s.preset === 'custom' ? cfg.img : []))
		.then((images) => buildIdle(s, images).then((first) => [images, first]))
		.then(([images, first]) => {
		const e = engine(cfg, images, first);
		if (!e) return;
		window.PXFE.engine = e;
		window.PXFE.loadImages = loadImages;
		let off = false;
		if (s.toggle && !cfg.tune) off = toggle(cfg, e.start, e.stop);
		if (!off) e.start();
		// A page left open past the end date stops by itself.
		if (cfg.to && !cfg.tune) {
			setInterval(() => Date.now() > cfg.to && e.destroy(), 60000);
		}
		document.dispatchEvent(new CustomEvent('pxfe:ready', { detail: e }));
	});
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
else boot();
