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

// Hoa mai: five rounded petals, a darker centre with stamens.
function mai(f, d, r, petal) {
	const sh = d.createRadialGradient(0, 0, 4, 0, 0, petal ? 50 : 34);
	sh.addColorStop(0, 'rgba(255,255,255,.35)');
	sh.addColorStop(1, 'rgba(255,255,255,0)');
	if (petal) {
		ellipse(f, 0, 4, 18, 30);
		d.fillStyle = sh;
		d.translate(0, 34);
		ellipse(d, 0, -30, 18, 30);
		return;
	}
	turn(f, r(), 5, () => ellipse(f, 0, -24, 15 + r() * 3, 22));
	d.fillStyle = sh;
	ellipse(d, 0, 0, 40, 40);
	d.fillStyle = '#fff';
	d.globalAlpha = 0.5;
	ellipse(d, 0, 0, 9, 9);
	d.lineWidth = 1.6;
	turn(d, r(), 9, () => {
		d.beginPath();
		d.moveTo(0, -6);
		d.lineTo(0, -15 - r() * 4);
		d.stroke();
		ellipse(d, 0, -17, 2, 2);
	});
}

// Hoa đào: five petals with a notch at the tip, a darker pink centre.
function dao(f, d, r, petal) {
	const p = (x) => {
		x.beginPath();
		x.moveTo(0, 0);
		x.bezierCurveTo(-20, -8, -22, -36, -7, -44);
		x.lineTo(0, -37);
		x.lineTo(7, -44);
		x.bezierCurveTo(22, -36, 20, -8, 0, 0);
		x.fill();
	};
	if (petal) {
		f.translate(0, 22);
		f.scale(1.15, 1.1);
		p(f);
		d.translate(0, 22);
		const g = d.createLinearGradient(0, 0, 0, -40);
		g.addColorStop(0, 'rgba(255,255,255,.45)');
		g.addColorStop(0.5, 'rgba(255,255,255,0)');
		d.fillStyle = g;
		d.scale(1.15, 1.1);
		p(d);
		return;
	}
	turn(f, r(), 5, () => p(f));
	d.globalAlpha = 0.45;
	ellipse(d, 0, 0, 11, 11);
	d.globalAlpha = 0.55;
	d.lineWidth = 1.4;
	turn(d, r(), 12, () => {
		d.beginPath();
		d.moveTo(0, -5);
		d.lineTo(0, -14 - r() * 6);
		d.stroke();
		ellipse(d, 0, -16 - r() * 4, 1.8, 1.8);
	});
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
			add(0.35, (f, d) => mai(f, d, r));
			add(0.25, (f, d) => mai(f, d, r));
			add(0.4, (f, d) => mai(f, d, r, 1));
			break;
		case 'hoa-dao':
			add(0.35, (f, d) => dao(f, d, r));
			add(0.25, (f, d) => dao(f, d, r));
			add(0.4, (f, d) => dao(f, d, r, 1));
			break;
		case 'mai-dao':
			add(0.3, (f, d) => mai(f, d, r), 0);
			add(0.2, (f, d) => mai(f, d, r, 1), 0);
			add(0.3, (f, d) => dao(f, d, r), 1);
			add(0.2, (f, d) => dao(f, d, r, 1), 1);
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
		default:
			for (let i = 0; i < 6; i++) add(s.crystals / 6, (f, d) => crystal(f, d, r));
			add((1 - s.crystals) * 0.6, (f) => round(f));
			add((1 - s.crystals) * 0.4, (f) => round(f, 1));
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

// images: loaded HTMLImageElements with .w (weight).
export function build(s, images) {
	const data = new Uint8Array(W * H * 4);
	let sprites = [];
	if (s.preset === 'custom' && images.length) {
		images.slice(0, 16).forEach((img, i) => {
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
		});
	}
	if (!sprites.length) {
		sprites = plan(s.preset === 'custom' ? { ...s, preset: 'snow' } : s);
		for (const sp of sprites) {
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
		}
	}
	return { data, sprites };
}
