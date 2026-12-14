// Seeded PRNG (mulberry32) and a weighted pick. Same seed, same look.
export const rng = (seed) => {
	let s = seed | 0;
	return () => {
		s = (s + 0x6d2b79f5) | 0;
		let t = Math.imul(s ^ (s >>> 15), 1 | s);
		t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
		return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
	};
};

export const pick = (r, items, weight) => {
	let total = 0;
	for (const it of items) total += weight(it);
	let x = r() * total;
	for (const it of items) {
		x -= weight(it);
		if (x <= 0) return it;
	}
	return items[items.length - 1];
};

export const hex = (h) => {
	const n = parseInt(h.slice(1), 16);
	return [((n >> 16) & 255) / 255, ((n >> 8) & 255) / 255, (n & 255) / 255];
};
