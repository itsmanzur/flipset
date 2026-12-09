// node bin/wporg-assets/build-animated-icon.js -> .wordpress-org/icon-128x128.gif, icon-256x256.gif
// Seeks the CSS animations in icon-animated.svg frame by frame, then encodes with ffmpeg (FFMPEG env or PATH).
const fs = require('fs');
const os = require('os');
const path = require('path');
const { spawnSync } = require('child_process');
const { launch } = require('./cdp');

const root = path.resolve(__dirname, '..', '..');
const outDir = path.join(root, '.wordpress-org');
const svg = fs.readFileSync(path.join(__dirname, 'icon-animated.svg'), 'utf8');
const FFMPEG = process.env.FFMPEG || 'ffmpeg';
const DURATION = 2800;
const FPS = 16;
const FRAMES = Math.round(DURATION / (1000 / FPS));

(async () => {
	const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'flipset-icon-'));
	const b = await launch();
	try {
		for (const size of [128, 256]) {
			await b.viewport(size, size, 1);
			const html = '<!doctype html><meta charset="utf-8"><style>html,body{margin:0;background:transparent}svg{display:block;width:' + size + 'px;height:' + size + 'px}</style>' + svg;
			await b.goto('data:text/html;charset=utf-8,' + encodeURIComponent(html), { wait: 300 });
			await b.send('Emulation.setDefaultBackgroundColorOverride', { color: { r: 0, g: 0, b: 0, a: 0 } });
			const dir = path.join(tmp, String(size));
			fs.mkdirSync(dir);
			for (let i = 0; i < FRAMES; i++) {
				await b.eval('document.getAnimations().forEach(a => { a.pause(); a.currentTime = ' + (i * (1000 / FPS)) + '; }); 1');
				await b.shot(path.join(dir, 'f' + String(i).padStart(3, '0') + '.png'), { clip: { x: 0, y: 0, width: size, height: size } });
			}
			const out = path.join(outDir, 'icon-' + size + 'x' + size + '.gif');
			const r = spawnSync(FFMPEG, [
				'-y', '-loglevel', 'error', '-framerate', String(FPS), '-i', path.join(dir, 'f%03d.png'),
				'-vf', 'split[a][b];[a]palettegen=reserve_transparent=1:max_colors=64:stats_mode=diff[p];[b][p]paletteuse=dither=bayer:bayer_scale=4:diff_mode=rectangle:alpha_threshold=128',
				'-loop', '0', out,
			], { stdio: 'inherit' });
			if (r.status !== 0) { throw new Error('ffmpeg failed'); }
			console.log('gif', size, Math.round(fs.statSync(out).size / 1024) + ' KB');
		}
	} finally {
		await b.close();
		fs.rmSync(tmp, { recursive: true, force: true });
	}
})().catch((e) => { console.error(e); process.exit(1); });
