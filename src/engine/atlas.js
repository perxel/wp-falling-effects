// The sprite atlas, drawn at runtime: 8 x 4 cells of 128 px (1024 x 512).
// Cells 0-15 are masks: R = shape, G = soft edge (for white flakes on light
// pages), B = shading (255 = full tint). Cells 16-31 hold custom images in
// colour (premultiplied RGBA). No image files ship for the presets.
import { rng } from './rng.js';

export const CELL = 128;
export const W = 1024;
export const H = 512;
const TAU = Math.PI * 2;

const canvas = () => {
	const c = document.createElement('canvas');
	c.width = c.height = CELL;
	const x = c.getContext('2d');
	x.translate(CELL / 2, CELL / 2);
	x.fillStyle = x.strokeStyle = '#fff';
	x.lineCap = x.lineJoin = 'round';
	return x;
};

const ellipse = (x, cx, cy, rx, ry, rot = 0) => {
	x.beginPath();
	x.ellipse(cx, cy, rx, ry, rot, 0, TAU);
	x.fill();
};

const turn = (x, k, n, f) => {
	for (let i = 0; i < n; i++) {
		x.save();
		x.rotate((i * TAU) / n + k);
		f();
		x.restore();
	}
};

// Six-sided crystal: arm length, thickness, side spurs, plate and tips all from the seed.
function crystal(f, d, r) {
	const arm = 40 + r() * 12;
	const th = 2.6 + r() * 3.4;
	const spurs = [];
	for (let i = 0, n = 1 + Math.floor(r() * 3); i < n; i++) {
		spurs.push([0.28 + r() * 0.55, (0.14 + r() * 0.3) * arm, th * (0.55 + r() * 0.4)]);
	}
	const plate = r() < 0.4 ? arm * (0.16 + r() * 0.14) : 0;
	const tip = r() < 0.5;
	f.lineWidth = th;
	turn(f, 0, 6, () => {
		f.lineWidth = th;
		f.beginPath();
		f.moveTo(0, 0);
		f.lineTo(0, -arm);
		f.stroke();
		for (const [at, len, w] of spurs) {
			const y = -at * arm;
			f.lineWidth = w;
			f.beginPath();
			f.moveTo(len * 0.866, y - len * 0.5);
			f.lineTo(0, y);
			f.lineTo(-len * 0.866, y - len * 0.5);
			f.stroke();
		}
		if (tip) ellipse(f, 0, -arm, th * 0.9, th * 1.4);
	});
	if (plate) {
		f.beginPath();
		for (let i = 0; i < 6; i++) f.lineTo(Math.sin((i * TAU) / 6) * plate, -Math.cos((i * TAU) / 6) * plate);
		f.fill();
		d.globalAlpha = 0.12;
		ellipse(d, 0, 0, plate * 0.6, plate * 0.6);
	}
}

function round(f, soft) {
	const g = f.createRadialGradient(0, 0, 0, 0, 0, 30);
	g.addColorStop(0, '#fff');
	g.addColorStop(soft ? 0.25 : 0.55, 'rgba(255,255,255,.95)');
	g.addColorStop(1, 'rgba(255,255,255,0)');
	f.fillStyle = g;
	ellipse(f, 0, 0, 30, 30);
}

// Fresh snow: a soft clump of flakes stuck together, irregular, a few loose bits.
function clump(f, d, r) {
	const n = 6 + Math.floor(r() * 5);
	for (let i = 0; i < n; i++) {
		const a = r() * TAU;
		const dist = i === 0 ? 0 : 8 + r() * 20;
		const rad = (i === 0 ? 20 : 9 + r() * 12) * (0.9 + r() * 0.2);
		const cx = Math.cos(a) * dist;
		const cy = Math.sin(a) * dist;
		const g = f.createRadialGradient(cx, cy, 0, cx, cy, rad);
		g.addColorStop(0, 'rgba(255,255,255,1)');
		g.addColorStop(0.6, 'rgba(255,255,255,.9)');
		g.addColorStop(1, 'rgba(255,255,255,0)');
		f.fillStyle = g;
		ellipse(f, cx, cy, rad, rad);
	}
	f.fillStyle = '#fff';
	for (let i = 0, m = 3 + Math.floor(r() * 4); i < m; i++) {
		const a = r() * TAU;
		const dist = 30 + r() * 12;
		ellipse(f, Math.cos(a) * dist, Math.sin(a) * dist, 2 + r() * 2.5, 2 + r() * 2.5);
	}
	// Shading: a little darker towards the lower right, so it reads as a lump.
	const sh = d.createLinearGradient(-30, -30, 34, 34);
	sh.addColorStop(0, 'rgba(255,255,255,0)');
	sh.addColorStop(1, 'rgba(255,255,255,.3)');
	d.fillStyle = sh;
	ellipse(d, 0, 0, 46, 46);
}

// Late, wet snow: a small heavy grain, firm edge, an irregular outline.
function grain(f, d, r) {
	const n = 11;
	const rx = 15 + r() * 6;
	const ry = 13 + r() * 5;
	f.beginPath();
	for (let i = 0; i < n; i++) {
		const a = (i * TAU) / n;
		const j = 0.85 + r() * 0.3;
		f.lineTo(Math.cos(a) * rx * j, Math.sin(a) * ry * j);
	}
	f.closePath();
	f.fill();
	const sh = d.createLinearGradient(0, -ry, 0, ry);
	sh.addColorStop(0, 'rgba(255,255,255,0)');
	sh.addColorStop(1, 'rgba(255,255,255,.35)');
	d.fillStyle = sh;
	ellipse(d, 0, 0, rx + 2, ry + 2);
}

// One loose hoa mai petal: a rounded oval, a little curled, darker at its base.
function maiPetal(f, d, r) {
	const len = 40 + r() * 10;
	const wid = 22 + r() * 9;
	const curl = (r() - 0.5) * 12;
	const shape = (x) => {
		x.beginPath();
		x.moveTo(0, len);
		x.bezierCurveTo(-wid * 1.1, len * 0.55, -wid + curl * 0.4, -len * 0.75, curl * 0.5, -len);
		x.bezierCurveTo(wid + curl * 0.6, -len * 0.75, wid * 1.1, len * 0.55, 0, len);
		x.fill();
	};
	shape(f);
	const g = d.createLinearGradient(0, len, 0, -len);
	g.addColorStop(0, 'rgba(255,255,255,.5)');
	g.addColorStop(0.45, 'rgba(255,255,255,0)');
	d.fillStyle = g;
	shape(d);
	// A faint crease down the middle and one side in shadow (the curl).
	d.globalAlpha = 0.18;
	d.lineWidth = 1.6;
	d.beginPath();
	d.moveTo(0, len * 0.9);
	d.quadraticCurveTo(curl * 0.3, 0, curl * 0.45, -len * 0.8);
	d.stroke();
	d.globalAlpha = 0.14;
	d.fillStyle = '#fff';
	ellipse(d, (curl > 0 ? -1 : 1) * wid * 0.55, 0, wid * 0.45, len * 0.75);
}

// One loose hoa đào petal: broad, with the small notch at its tip.
function daoPetal(f, d, r) {
	const k = 1.3 + r() * 0.3;
	const sk = (r() - 0.5) * 0.35;
	const notch = 4 + r() * 4;
	const shape = (x) => {
		x.save();
		x.transform(1, 0, sk, 1, 0, 0);
		x.scale(k, k);
		x.translate(0, 22);
		x.beginPath();
		x.moveTo(0, 0);
		x.bezierCurveTo(-24, -8, -26, -38, -8, -46);
		x.lineTo(0, -46 + notch);
		x.lineTo(8, -46);
		x.bezierCurveTo(26, -38, 24, -8, 0, 0);
		x.fill();
		x.restore();
	};
	shape(f);
	const g = d.createLinearGradient(0, 22 * k, 0, -26 * k);
	g.addColorStop(0, 'rgba(255,255,255,.5)');
	g.addColorStop(0.5, 'rgba(255,255,255,0)');
	d.fillStyle = g;
	shape(d);
	d.globalAlpha = 0.16;
	d.lineWidth = 1.4;
	d.beginPath();
	d.moveTo(0, 20 * k);
	d.lineTo(sk * -20, -18 * k);
	d.stroke();
}

function leaf(f, d, w) {
	f.beginPath();
	f.moveTo(0, -50);
	f.quadraticCurveTo(w, -14, 0, 48);
	f.quadraticCurveTo(-w, -14, 0, -50);
	f.fill();
	d.globalAlpha = 0.35;
	d.lineWidth = 2;
	d.beginPath();
	d.moveTo(0, -46);
	d.lineTo(0, 52);
	for (let y = -30; y < 34; y += 14) {
		d.moveTo(0, y + 10);
		d.lineTo(w * 0.42, y);
		d.moveTo(0, y + 10);
		d.lineTo(-w * 0.42, y);
	}
	d.stroke();
}

function heart(f, d, shine) {
	const p = (x) => {
		x.beginPath();
		x.moveTo(0, 30);
		x.bezierCurveTo(-56, -6, -30, -54, 0, -24);
		x.bezierCurveTo(30, -54, 56, -6, 0, 30);
		x.fill();
	};
	p(f);
	if (shine) {
		d.globalAlpha = 0.2;
		d.translate(0, 4);
		d.scale(0.9, 0.9);
		p(d);
	}
}

const confetti = [
	(f) => f.fillRect(-20, -10, 40, 20),
	(f) => ellipse(f, 0, 0, 14, 14),
	(f) => f.fillRect(-6, -34, 12, 68),
];

// Sprite list for a preset: { cell, w (weight), ci (colour index), draw }.
function plan(s) {
	const r = rng(s.seed);
	const out = [];
	const add = (w, draw, ci) => out.push({ cell: out.length, w, ci, draw });
	switch (s.preset) {
		case 'hoa-mai':
			for (let i = 0; i < 5; i++) add(1, (f, d) => maiPetal(f, d, r));
			break;
		case 'hoa-dao':
			for (let i = 0; i < 5; i++) add(1, (f, d) => daoPetal(f, d, r));
			break;
		case 'mai-dao':
			for (let i = 0; i < 3; i++) add(1, (f, d) => maiPetal(f, d, r), 0);
			for (let i = 0; i < 3; i++) add(1, (f, d) => daoPetal(f, d, r), 1);
			break;
		case 'leaves':
			for (const w of [20, 28, 36]) add(1, (f, d) => leaf(f, d, w));
			break;
		case 'confetti':
			for (const c of confetti) add(1, c);
			break;
		case 'hearts':
			add(1, (f, d) => heart(f, d));
			add(1, (f, d) => heart(f, d, 1));
			break;
		default: {
			// Snow: a share of crystals, the rest the preset's own flakes.
			const c = s.crystals;
			if (c > 0) for (let i = 0; i < 6; i++) add(c / 6, (f, d) => crystal(f, d, r));
			if (s.preset === 'snow-fresh') {
				for (let i = 0; i < 6; i++) add((1 - c) / 6, (f, d) => clump(f, d, r));
			} else if (s.preset === 'snow-wet') {
				for (let i = 0; i < 5; i++) add((1 - c) / 5, (f, d) => grain(f, d, r));
			} else {
				add((1 - c) * 0.6, (f) => round(f));
				add((1 - c) * 0.4, (f) => round(f, 1));
			}
		}
	}
	return out;
}

// Soft edge: the shape dilated and blurred by stamping it in a ring.
function edge(src) {
	const e = canvas();
	e.setTransform(1, 0, 0, 1, 0, 0);
	e.globalAlpha = 0.16;
	for (let i = 0; i < 12; i++) {
		const a = (i * TAU) / 12;
		for (const rad of [1.5, 3.5]) e.drawImage(src.canvas, Math.cos(a) * rad, Math.sin(a) * rad);
	}
	return e;
}

const alpha = (x) => x.getImageData(0, 0, CELL, CELL).data;

function blit(data, cell, fn) {
	const ox = (cell % 8) * CELL;
	const oy = Math.floor(cell / 8) * CELL;
	for (let y = 0; y < CELL; y++) {
		for (let x = 0; x < CELL; x++) fn(((oy + y) * W + ox + x) * 4, (y * CELL + x) * 4);
	}
}

// The atlas as a job of small steps (one image or one sprite each), so the
// first build can run in idle time without one long task at page load.
// images: loaded HTMLImageElements with .w (weight).
function job(s, images) {
	const data = new Uint8Array(W * H * 4);
	let sprites = [];
	const steps = [];
	if (s.preset === 'custom' && images.length) {
		images.slice(0, 16).forEach((img, i) =>
			steps.push(() => {
				const c = canvas();
				const k = 108 / Math.max(img.naturalWidth || img.width || 1, img.naturalHeight || img.height || 1);
				const w = (img.naturalWidth || img.width) * k;
				const h = (img.naturalHeight || img.height) * k;
				try {
					c.drawImage(img, -w / 2, -h / 2, w, h);
					const px = alpha(c);
					blit(data, 16 + i, (o, p) => {
						const a = px[p + 3] / 255;
						data[o] = px[p] * a;
						data[o + 1] = px[p + 1] * a;
						data[o + 2] = px[p + 2] * a;
						data[o + 3] = px[p + 3];
					});
					sprites.push({ cell: 16 + i, w: img.w, colour: 1 });
				} catch (e) {
					// A tainted (cross-origin) image is skipped.
				}
			})
		);
	}
	// Preset sprites, used when there are no (usable) custom images.
	steps.push(() => {
		if (sprites.length) return;
		sprites = plan(s.preset === 'custom' ? { ...s, preset: 'snow' } : s);
		for (const sp of sprites) {
			steps.push(() => {
				const f = canvas();
				const d = canvas();
				sp.draw(f, d);
				const fa = alpha(f);
				const ea = alpha(edge(f));
				const da = alpha(d);
				blit(data, sp.cell, (o, p) => {
					data[o] = fa[p + 3];
					data[o + 1] = ea[p + 3];
					data[o + 2] = 255 - da[p + 3];
					data[o + 3] = Math.max(fa[p + 3], ea[p + 3]);
				});
			});
		}
	});
	let i = 0;
	return {
		step() {
			if (i < steps.length) steps[i++]();
			return i < steps.length;
		},
		result: () => ({ data, sprites }),
	};
}

// All at once (the tuner, after a change).
export function build(s, images) {
	const j = job(s, images);
	while (j.step());
	return j.result();
}

// In idle time, in slices of about 8 ms: for the first build after load.
export function buildIdle(s, images) {
	const idle = window.requestIdleCallback ? (f) => window.requestIdleCallback(f, { timeout: 300 }) : (f) => setTimeout(f, 16);
	return new Promise((done) => {
		const j = job(s, images);
		const run = () => {
			const t0 = performance.now();
			while (j.step()) {
				if (performance.now() - t0 > 8) return idle(run);
			}
			done(j.result());
		};
		idle(run);
	});
}
