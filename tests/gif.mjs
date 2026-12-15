// The README GIF and the listing GIFs, filmed on tests/showcase/ (a full-screen
// photo and the effect over it; no WordPress, no panel).
// Run: python3 -m http.server 8765 (repo root), then
//      perl -e 'alarm 900; exec @ARGV' node tests/gif.mjs
// Needs ffmpeg and gifsicle. Writes .wordpress-org/gif-<scene>.gif (the README
// grid), the listing stills .wordpress-org/screenshot-{1,2,4,6}.png and
// /tmp/pxfe-gif/banner-shot.png (the picture in the brand-assets banner).
import { chromium } from 'playwright';
import { mkdirSync, rmSync, writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { join } from 'node:path';

const root = new URL('..', import.meta.url).pathname;
const ORG = join(root, '.wordpress-org');
const TMP = '/tmp/pxfe-gif';
const W = 1440, H = 810;
const base = 'http://127.0.0.1:8765/tests/showcase/';

const browser = await chromium.launch({ args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });

// Films one scene for `secs` after a warm-up, as JPEG frames with their times.
async function film(scene, secs, warm = 3000, act) {
	const dir = join(TMP, scene);
	rmSync(dir, { recursive: true, force: true });
	mkdirSync(dir, { recursive: true });
	const p = await browser.newPage({ viewport: { width: W, height: H } });
	await p.goto(`${base}?scene=${scene}`, { timeout: 30000 });
	await p.waitForTimeout(warm);
	const cdp = await p.context().newCDPSession(p);
	const frames = [];
	cdp.on('Page.screencastFrame', async (f) => {
		frames.push({ data: f.data, t: f.metadata.timestamp });
		await cdp.send('Page.screencastFrameAck', { sessionId: f.sessionId }).catch(() => {});
	});
	await cdp.send('Page.startScreencast', { format: 'jpeg', quality: 92, maxWidth: W, maxHeight: H, everyNthFrame: 1 });
	const t0 = Date.now();
	if (act) await act(p);
	const left = secs * 1000 - (Date.now() - t0);
	if (left > 0) await p.waitForTimeout(left);
	await cdp.send('Page.stopScreencast');
	await p.close();
	// ffmpeg concat list with each frame's real duration.
	let list = '';
	frames.forEach((f, i) => {
		const file = join(dir, `${String(i).padStart(5, '0')}.jpg`);
		writeFileSync(file, Buffer.from(f.data, 'base64'));
		const next = frames[i + 1] ? frames[i + 1].t : f.t + 1 / 30;
		list += `file '${file}'\nduration ${Math.max(0.001, next - f.t).toFixed(4)}\n`;
	});
	writeFileSync(join(dir, 'list.txt'), list);
	const mp4 = join(TMP, `${scene}.mp4`);
	execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', join(dir, 'list.txt'), '-vf', `fps=30,scale=${W}:${H}`, '-t', String(secs), '-c:v', 'libx264', '-crf', '14', '-pix_fmt', 'yuv420p', mp4]);
	console.log(scene, frames.length, 'frames');
	return mp4;
}

// One GIF from one clip, with its own palette (720 wide, 12 fps).
function gif(clip, out, fade) {
	const f = `fps=12,scale=720:-1:flags=lanczos${fade ? ',fade=t=in:st=0:d=0.35,fade=t=out:st=2.65:d=0.35' : ''},split[a][b];[a]palettegen=max_colors=144:stats_mode=diff[p];[b][p]paletteuse=dither=bayer:bayer_scale=4:diff_mode=rectangle`;
	execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-i', clip, '-filter_complex', f, '-loop', '0', out]);
	return out;
}
const kb = (f) => Math.round(Number(execFileSync('stat', ['-f', '%z', f]).toString()) / 1024);

// The cursor sweeps across the snow twice.
const sweep = async (p) => {
	await p.mouse.move(120, 300);
	for (const [x, y] of [[1320, 420], [200, 560], [1300, 300]]) {
		await p.mouse.move(x, y, { steps: 40 });
		await p.waitForTimeout(150);
	}
};

const clips = {
	snow: await film('snow', 3),
	blizzard: await film('blizzard', 3),
	petals: await film('petals', 3),
	settle: await film('settle', 3, 15000),
	cursor: await film('cursor', 3, 2500, sweep),
	images: await film('images', 3),
};
// One GIF per scene for the README grid.
for (const k of Object.keys(clips)) {
	const out = join(ORG, `gif-${k}.gif`);
	gif(clips[k], out, false);
	execFileSync('gifsicle', ['-O3', '-b', out]);
	console.log(`gif-${k}.gif`, kb(out), 'KB');
}

// Listing stills for the effect screenshots (3 and 5, the admin bar menu and the
// settings page, come from tests/art.mjs): the middle frame of each clip.
for (const [n, k] of [[1, 'snow'], [2, 'petals'], [4, 'settle'], [6, 'images']]) {
	execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-ss', '1.5', '-i', clips[k], '-frames:v', '1', join(ORG, `screenshot-${n}.png`)]);
}

// The banner's picture (brand-assets entry falling-effects): snow, no label.
{
	const p = await browser.newPage({ viewport: { width: 1440, height: 900 } });
	await p.goto(`${base}?scene=snow&label=0`, { timeout: 30000 });
	await p.waitForTimeout(4000);
	await p.screenshot({ path: join(TMP, 'banner-shot.png') });
	await p.close();
}

await browser.close();
