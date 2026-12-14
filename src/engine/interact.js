// Cursor interaction with real cause and effect. Each flake keeps its own
// state on the CPU (an offset from its track, a velocity, heat, how far it
// has faded), so a pushed flake flies off, slows down by air drag and falls
// on from where it ended up; a melted or popped flake is gone until it wraps
// round to the top and comes back as a new flake. The flake's base track is
// the same formula as the vertex shader's, worked out here only for distance
// to the pointer. Result per flake, uploaded as one attribute: offset x, y,
// scale, alpha. Costs well under a millisecond for a few hundred flakes.
import { STRIDE } from './particles.js';

const TAU = Math.PI * 2;
const DRAG = 2.2; // per second: how fast air slows a pushed flake
const GRAVITY = 900; // px/s² for a melted drop

export function createInteract() {
	let n = 0;
	let off = new Float32Array(0);
	let vel = new Float32Array(0);
	let heat = new Float32Array(0);
	let gone = new Float32Array(0);
	let cyc = new Float64Array(0);
	let dyn = new Float32Array(0);
	let busy = false;

	const clear = (i) => {
		off[2 * i] = off[2 * i + 1] = vel[2 * i] = vel[2 * i + 1] = 0;
		heat[i] = gone[i] = 0;
		dyn[4 * i] = dyn[4 * i + 1] = 0;
		dyn[4 * i + 2] = dyn[4 * i + 3] = 1;
	};

	return {
		reset(count) {
			n = count;
			off = new Float32Array(2 * n);
			vel = new Float32Array(2 * n);
			heat = new Float32Array(n);
			gone = new Float32Array(n);
			cyc = new Float64Array(n).fill(NaN);
			dyn = new Float32Array(4 * n);
			for (let i = 0; i < n; i++) clear(i);
			busy = false;
			return dyn;
		},
		// How many flakes are moved, melting/melted, gone (for tests and the tuner).
		stats() {
			let moved = 0;
			let hot = 0;
			let out = 0;
			for (let i = 0; i < n; i++) {
				if (off[2 * i] || off[2 * i + 1]) moved++;
				if (heat[i] > 0) hot++;
				if (gone[i] >= 1) out++;
			}
			return { n, moved, hot, gone: out };
		},
		// inst: the instance data; u: this frame's uniforms; ptr: [x, y]; pv: pointer velocity [vx, vy] px/s.
		// Returns the attribute array when it changed, else null.
		step(dt, inst, mode, radius, u, ptr, pv) {
			if (!n || (!mode && !busy)) return null;
			const D = u.uDepth;
			const m = u.uSizeMax * 1.5;
			const Rx = u.uRes[0] + 2 * m;
			const Ry = u.uRes[1] + 2 * m;
			const speed = Math.hypot(pv[0], pv[1]);
			let any = false;
			for (let i = 0; i < n; i++) {
				const o = i * STRIDE;
				const d = inst[o + 2];
				const df = 1 - D + D * d;
				// Base track, as in the vertex shader.
				const yy = inst[o + 1] * Ry + u.uFall * (0.7 + 0.6 * inst[o + 7]) * df;
				const c = Math.floor(yy / Ry);
				if (c !== cyc[i]) {
					// Wrapped round to the top: a new flake.
					cyc[i] = c;
					if (heat[i] || gone[i] || off[2 * i] || off[2 * i + 1]) clear(i);
				}
				if (gone[i] >= 1) {
					any = true; // stays gone until it wraps: keep watching
					continue;
				}
				const y = yy - c * Ry - m;
				const xx = inst[o] * Rx + u.uWind * df + u.uSway * inst[o + 13] * df * Math.sin(u.uSwayT * TAU * (0.7 + 0.6 * inst[o + 3]) + inst[o + 12]);
				const x = (((xx % Rx) + Rx) % Rx) - m;
				let px = x + off[2 * i];
				let py = y + off[2 * i + 1];
				const dx = px - ptr[0];
				const dy = py - ptr[1];
				const l = Math.hypot(dx, dy) || 0.01;
				const R = radius * (0.6 + 0.4 * df); // far (small) flakes react over a smaller area
				const f = l < R ? (1 - l / R) * (1 - l / R) : 0;
				const nx = dx / l;
				const ny = dy / l;
				const k = Math.min(1, dt * 8);
				if (mode === 1 && f > 0) {
					// Push: the moving cursor drags the air with it and throws flakes outwards.
					vel[2 * i] += (pv[0] - vel[2 * i]) * f * k * 0.8 + nx * speed * f * k * 0.5;
					vel[2 * i + 1] += (pv[1] - vel[2 * i + 1]) * f * k * 0.8 + ny * speed * f * k * 0.5;
					// A solid core: flakes slide round a still cursor instead of passing through it.
					const core = R * 0.28;
					if (l < core) {
						off[2 * i] += nx * (core - l);
						off[2 * i + 1] += ny * (core - l);
						const vn = vel[2 * i] * nx + vel[2 * i + 1] * ny;
						if (vn < 0) {
							vel[2 * i] -= vn * nx;
							vel[2 * i + 1] -= vn * ny;
						}
					}
				} else if (mode === 4 && f > 0 && speed > 15) {
					// Swirl: the cursor's wake spins; its sense follows which side the flake is on.
					const side = Math.sign(pv[0] * dy - pv[1] * dx) || 1;
					vel[2 * i] += (-ny * side * speed * 0.9 + pv[0] * 0.25) * f * k;
					vel[2 * i + 1] += (nx * side * speed * 0.9 + pv[1] * 0.25) * f * k;
				} else if (mode === 2 && f > 0 && heat[i] < 1) {
					// Melt: warmth near the cursor; a hot flake turns into a drop.
					heat[i] = Math.min(1, heat[i] + dt * 3 * f);
				} else if (mode === 3 && l < R * 0.55 && !gone[i]) {
					// Vanish: touched, it pops.
					gone[i] = 0.001;
				}
				let scale = 1;
				let alpha = 1;
				if (heat[i] > 0) {
					scale = 1 - 0.62 * heat[i];
					alpha = 1 - 0.3 * heat[i];
					if (heat[i] >= 1) {
						// A drop: falls under gravity and is gone in about half a second.
						vel[2 * i + 1] += GRAVITY * dt;
						gone[i] = Math.min(1, gone[i] + dt / 0.55);
						alpha *= 1 - gone[i];
					}
				} else if (gone[i] > 0) {
					gone[i] = Math.min(1, gone[i] + dt / 0.22);
					scale = 1 + 0.45 * gone[i];
					alpha = 1 - gone[i];
				}
				// Move by its own velocity; air drag slows it (a drop keeps falling).
				off[2 * i] += vel[2 * i] * dt;
				off[2 * i + 1] += vel[2 * i + 1] * dt;
				const drag = Math.exp(-DRAG * dt);
				vel[2 * i] *= drag;
				if (heat[i] < 1) vel[2 * i + 1] *= drag;
				if (Math.abs(vel[2 * i]) < 0.5) vel[2 * i] = 0;
				if (heat[i] < 1 && Math.abs(vel[2 * i + 1]) < 0.5) vel[2 * i + 1] = 0;
				dyn[4 * i] = off[2 * i];
				dyn[4 * i + 1] = off[2 * i + 1];
				dyn[4 * i + 2] = scale;
				dyn[4 * i + 3] = gone[i] >= 1 ? 0 : alpha;
				if (off[2 * i] || off[2 * i + 1] || heat[i] || gone[i]) any = true;
			}
			const changed = any || busy;
			busy = any;
			return changed ? dyn : null;
		},
	};
}
