// Per-instance attributes, 16 floats each, from a seeded PRNG. The motion is
// worked out on the graphics card from these and a few uniforms; the CPU never
// touches a particle per frame.
import { rng, pick, hex } from './rng.js';

export const STRIDE = 16;

export function count(s, w, h) {
	let n = (s.density * w * h) / 1e6;
	if (w < 768) n *= s.phone_density;
	return Math.max(0, Math.min(s.max_count, Math.round(n)));
}

export function build(s, sprites, n) {
	const r = rng(s.seed * 7 + 1);
	const out = new Float32Array(n * STRIDE);
	const colors = s.colors.length ? s.colors : [{ c: '#ffffff', w: 1 }];
	const tints = colors.map((c) => hex(c.c));
	for (let i = 0; i < n; i++) {
		const o = i * STRIDE;
		const sp = pick(r, sprites, (x) => x.w);
		let tint = [1, 1, 1];
		if (!sp.colour) {
			tint = sp.ci !== undefined && tints[sp.ci] ? tints[sp.ci] : tints[colors.indexOf(pick(r, colors, (c) => c.w))];
		}
		out[o] = r(); // x0
		out[o + 1] = r(); // y0
		out[o + 2] = Math.pow(r(), 1.4); // depth: more far than near
		out[o + 3] = r(); // seed
		out[o + 4] = sp.cell;
		out[o + 5] = sp.colour ? 1 : 0;
		out[o + 6] = r(); // size
		out[o + 7] = r(); // speed
		out[o + 8] = tint[0];
		out[o + 9] = tint[1];
		out[o + 10] = tint[2];
		out[o + 11] = r(); // alpha
		out[o + 12] = r() * 6.2832; // phase
		out[o + 13] = 0.4 + 0.6 * r(); // sway amount
		out[o + 14] = r() * 3.1416; // tumble axis
		out[o + 15] = (0.6 + 0.8 * r()) * (r() < 0.5 ? -1 : 1); // tumble rate
	}
	return out;
}
