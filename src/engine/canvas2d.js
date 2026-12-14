// 2D canvas fallback when WebGL is missing: the same motion on the CPU, a
// smaller count, tinted sprites cached per cell and colour.
import { CELL, W } from './atlas.js';
import { STRIDE } from './particles.js';

export const MAX_2D = 250;

export function create(canvas) {
	const x = canvas.getContext('2d');
	if (!x) return null;
	let data;
	let arr = new Float32Array(0);
	let cache = {};
	let edgeKey = '';

	const sprite = (cell, r, g, b, colour, v) => {
		const key = cell + ',' + r + ',' + g + ',' + b;
		if (cache[key]) return cache[key];
		const c = document.createElement('canvas');
		c.width = c.height = CELL;
		const cx = c.getContext('2d');
		const img = cx.createImageData(CELL, CELL);
		const ox = (cell % 8) * CELL;
		const oy = Math.floor(cell / 8) * CELL;
		const [er, eg, eb] = v.uEdgeC;
		for (let y = 0; y < CELL; y++) {
			for (let i = 0; i < CELL; i++) {
				const o = ((oy + y) * W + ox + i) * 4;
				const p = (y * CELL + i) * 4;
				if (colour) {
					const a = data[o + 3] / 255 || 1;
					img.data[p] = data[o] / a;
					img.data[p + 1] = data[o + 1] / a;
					img.data[p + 2] = data[o + 2] / a;
					img.data[p + 3] = data[o + 3];
					continue;
				}
				const f = data[o] / 255;
				const e = (data[o + 1] / 255) * v.uEdge * (1 - f);
				const a = f + e || 1e-3;
				const l = data[o + 2] / 255;
				img.data[p] = ((r * l * f + er * e) / a) * 255;
				img.data[p + 1] = ((g * l * f + eg * e) / a) * 255;
				img.data[p + 2] = ((b * l * f + eb * e) / a) * 255;
				img.data[p + 3] = (f + e) * 255;
			}
		}
		cx.putImageData(img, 0, 0);
		return (cache[key] = c);
	};

	return {
		kind: '2d',
		atlas(d) {
			data = d;
			cache = {};
		},
		instances(a) {
			arr = a;
		},
		frame(v, n) {
			const dpr = canvas.width / v.uRes[0];
			x.setTransform(1, 0, 0, 1, 0, 0);
			x.clearRect(0, 0, canvas.width, canvas.height);
			const k = v.uEdge + ',' + v.uEdgeC;
			if (k !== edgeKey) {
				cache = {};
				edgeKey = k;
			}
			const [rw, rh] = v.uRes;
			const m = v.uSizeMax * 1.5;
			const R = [rw + 2 * m, rh + 2 * m];
			const mod = (a, b) => ((a % b) + b) % b;
			n = Math.min(n, MAX_2D, arr.length / STRIDE);
			for (let i = 0; i < n; i++) {
				const o = i * STRIDE;
				const d = arr[o + 2];
				const df = 1 - v.uDepth + v.uDepth * d;
				const sz = v.uSizeMin + (v.uSizeMax - v.uSizeMin) * Math.min(1, Math.max(0, d * v.uDepth + arr[o + 6] * (1 - v.uDepth)));
				const y = mod(arr[o + 1] * R[1] + v.uFall * (0.7 + 0.6 * arr[o + 7]) * df, R[1]) - m;
				const xx = mod(arr[o] * R[0] + v.uWind * df + v.uSway * arr[o + 13] * df * Math.sin(v.uSwayT * 6.2832 * (0.7 + 0.6 * arr[o + 3]) + arr[o + 12]), R[0]) - m;
				const c = Math.cos(v.uTumbleT * arr[o + 15] + arr[o + 12]);
				const ax = arr[o + 14];
				x.setTransform(dpr, 0, 0, dpr, xx * dpr, y * dpr);
				x.rotate(v.uSpinT * (arr[o + 3] * 2 - 1) + arr[o + 12] * 3 + ax);
				x.scale(1 + (c - 1) * v.uTumble || 1e-3, 1);
				x.rotate(-ax);
				x.globalAlpha = (v.uOpMin + (v.uOpMax - v.uOpMin) * arr[o + 11]) * (0.55 + 0.45 * df);
				const sp = sprite(arr[o + 4], arr[o + 8], arr[o + 9], arr[o + 10], arr[o + 5] > 0.5, v);
				x.drawImage(sp, -sz / 2, -sz / 2, sz, sz);
			}
		},
		lost: () => false,
	};
}
