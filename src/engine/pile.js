// Settling: snow piling up along the bottom of the screen, melting slowly.
// Its own small 2D canvas pinned to the bottom edge, above the falling flakes,
// so flakes that reach it look like they land in it. A height per 5 px column:
// random "landings" add to it (more with more snow, less as it gets tall),
// melting takes from it, and neighbours smooth into each other. Snowfall comes
// and goes in a slow cycle, so the pile visibly grows and shrinks.
import { hex } from './rng.js';

const STEP = 5;

export function createPile() {
	const c = document.createElement('canvas');
	c.setAttribute('aria-hidden', 'true');
	c.className = 'pxfe-pile';
	// Pinned and hidden from the start: an unstyled canvas is a 300x150 block
	// after the footer, a blank gap under every page while Settle is off.
	c.style.cssText = 'position:fixed;left:0;right:0;bottom:0;width:100%;pointer-events:none;display:none';
	const x = c.getContext('2d');
	let w = 0;
	let ch = 0;
	let dpr = 1;
	let hs = new Float32Array(0);
	let tmp = new Float32Array(0);
	let shown = false;
	let since = 1;
	// Drifts: some stretches catch more snow than others (two slow waves, random phase).
	const ph = [Math.random() * 6.28, Math.random() * 6.28];
	const drift = (i) => Math.max(0.15, 0.75 + 0.35 * Math.sin(i * 0.045 + ph[0]) + 0.25 * Math.sin(i * 0.13 + ph[1]));

	const size = (maxH) => {
		const nw = window.innerWidth;
		const nh = Math.ceil(maxH * 1.25) + 6;
		if (nw === w && nh === ch) return;
		w = nw;
		ch = nh;
		dpr = Math.min(window.devicePixelRatio || 1, 1.5);
		c.width = Math.round(w * dpr);
		c.height = Math.round(ch * dpr);
		c.style.height = ch + 'px';
		const n = Math.ceil(w / STEP) + 2;
		if (n !== hs.length) {
			// Keep the pile when the window resizes: stretch the old heights.
			const old = hs;
			hs = new Float32Array(n);
			tmp = new Float32Array(n);
			if (old.length) for (let i = 0; i < n; i++) hs[i] = old[Math.min(old.length - 1, Math.floor((i * old.length) / n))];
		}
	};

	const draw = (s) => {
		x.setTransform(dpr, 0, 0, dpr, 0, 0);
		x.clearRect(0, 0, w, ch);
		const n = hs.length;
		const top = (i) => ch - hs[i];
		x.beginPath();
		x.moveTo(0, ch);
		x.lineTo(0, top(0));
		for (let i = 1; i < n - 1; i++) x.quadraticCurveTo(i * STEP, top(i), (i + 0.5) * STEP, (top(i) + top(i + 1)) / 2);
		x.lineTo(w, top(n - 1));
		x.lineTo(w, ch);
		x.closePath();
		const col = (s.colors && s.colors[0] && s.colors[0].c) || '#ffffff';
		const e = hex(s.edge_color || '#5e6560').map((v) => Math.round(v * 255));
		// Fill: the flake colour, a touch of the edge colour low down for depth.
		const g = x.createLinearGradient(0, ch - s.settle_height, 0, ch);
		g.addColorStop(0, col);
		g.addColorStop(1, `rgba(${e[0]},${e[1]},${e[2]},0.18)`);
		x.fillStyle = col;
		x.fill();
		x.fillStyle = g;
		x.globalAlpha = 0.6;
		x.fill();
		x.globalAlpha = 1;
		// The top contour: a soft rim in the edge colour so a white pile reads on a light page.
		const rim = Math.max(0.15, s.edge || 0);
		x.beginPath();
		x.moveTo(0, top(0));
		for (let i = 1; i < n - 1; i++) x.quadraticCurveTo(i * STEP, top(i), (i + 0.5) * STEP, (top(i) + top(i + 1)) / 2);
		x.strokeStyle = `rgba(${e[0]},${e[1]},${e[2]},${0.22 * rim})`;
		x.lineWidth = 5;
		x.stroke();
		x.strokeStyle = `rgba(${e[0]},${e[1]},${e[2]},${0.55 * rim})`;
		x.lineWidth = 1.2;
		x.stroke();
	};

	return {
		el: c,
		// dt in seconds, s = the effective settings, t = running time.
		frame(dt, s, t) {
			if (!s.settle || String(s.preset).indexOf('snow') !== 0) {
				if (shown) {
					c.style.display = 'none';
					shown = false;
				}
				return;
			}
			if (!shown) {
				c.style.cssText = 'position:fixed;left:0;right:0;bottom:0;width:100%;pointer-events:none;display:block;z-index:' + s.z_index;
				shown = true;
			}
			const H = s.settle_height;
			size(H);
			if (!dt) return;
			const n = hs.length;
			// Growth when empty, in px per second: more snow piles faster.
			const cycle = 0.6 + 0.4 * Math.sin(t / 37);
			const g = (H / 18) * Math.min(3, Math.max(0.3, s.density / 70)) * cycle;
			const hits = Math.max(1, Math.round(n * dt * 2));
			const each = (g * dt * n) / hits;
			for (let k = 0; k < hits; k++) {
				const i = Math.floor(Math.random() * n);
				const a = each * drift(i) * (0.4 + Math.random() * 1.2) * Math.max(0, 1 - hs[i] / (H * Math.min(1, drift(i))));
				hs[i] += a * 0.5;
				if (i > 0) hs[i - 1] += a * 0.25;
				if (i < n - 1) hs[i + 1] += a * 0.25;
			}
			// Melting: faster where it is tall; it never melts below a thin film once it has settled.
			const m = (s.melt * H) / 25;
			const relax = Math.min(1, dt * 7);
			for (let i = 0; i < n; i++) {
				const h = hs[i];
				const l = i > 0 ? hs[i - 1] : h;
				const r = i < n - 1 ? hs[i + 1] : h;
				tmp[i] = Math.max(0, Math.min(H, h + relax * 0.07 * (l + r - 2 * h) - m * dt * (0.3 + (0.7 * h) / H)));
			}
			const swap = hs;
			hs = tmp;
			tmp = swap;
			// The pile changes slowly: redraw at most 20 times a second.
			since += dt;
			if (since >= 0.05) {
				since = 0;
				draw(s);
			}
		},
		height() {
			let sum = 0;
			for (let i = 0; i < hs.length; i++) sum += hs[i];
			return hs.length ? sum / hs.length : 0;
		},
		hide(off) {
			c.style.visibility = off ? 'hidden' : '';
		},
		destroy() {
			c.remove();
		},
	};
}
