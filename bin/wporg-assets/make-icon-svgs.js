// node bin/wporg-assets/make-icon-svgs.js -> icon.svg (static) + icon-animated.svg (page-turn loop)
// Single source of truth for the artwork; build-icons.js renders the PNGs, build-animated-icon.js the GIFs.
const fs = require('fs');
const path = require('path');

const defs = `
	<defs>
		<linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
			<stop offset="0" stop-color="#4f46e5"/>
			<stop offset=".55" stop-color="#7c3aed"/>
			<stop offset="1" stop-color="#a855f7"/>
		</linearGradient>
		<radialGradient id="glow" cx=".25" cy=".15" r=".7">
			<stop offset="0" stop-color="#fff" stop-opacity=".35"/>
			<stop offset="1" stop-color="#fff" stop-opacity="0"/>
		</radialGradient>
		<linearGradient id="flap" x1="0" y1="0" x2="1" y2="1">
			<stop offset="0" stop-color="#ffffff"/>
			<stop offset="1" stop-color="#c7d2fe"/>
		</linearGradient>
		<linearGradient id="tag" x1="0" y1="0" x2="0" y2="1">
			<stop offset="0" stop-color="#ff7a59"/>
			<stop offset="1" stop-color="#f43f5e"/>
		</linearGradient>
		<linearGradient id="shR" x1="0" y1="0" x2="1" y2="0">
			<stop offset="0" stop-color="#312e81" stop-opacity=".9"/>
			<stop offset="1" stop-color="#312e81" stop-opacity="0"/>
		</linearGradient>
		<linearGradient id="shL" x1="1" y1="0" x2="0" y2="0">
			<stop offset="0" stop-color="#312e81" stop-opacity=".7"/>
			<stop offset="1" stop-color="#312e81" stop-opacity="0"/>
		</linearGradient>
		<filter id="drop" x="-20%" y="-20%" width="140%" height="160%">
			<feDropShadow dx="0" dy="5" stdDeviation="5" flood-color="#1e1b4b" flood-opacity=".45"/>
		</filter>
	</defs>`;

const bgLayer = `
	<rect width="256" height="256" rx="58" fill="url(#bg)"/>
	<rect width="256" height="256" rx="58" fill="url(#glow)"/>`;

// "PDF" drawn as strokes so it never depends on an installed font.
const tag = `
	<g filter="url(#drop)">
		<rect x="118" y="154" width="108" height="56" rx="15" fill="url(#tag)" stroke="#fff" stroke-width="5"/>
		<g fill="none" stroke="#fff" stroke-width="7.5" stroke-linecap="round" stroke-linejoin="round">
			<path d="M133 196V170H145a8 8 0 0 1 0 16H133"/>
			<path d="M160 170V196H167a13 13 0 0 0 0-26H160"/>
			<path d="M192 196V170H210M192 183H206"/>
		</g>
	</g>`;

// the whole book is scaled down and lifted so the tag has room
const place = 'translate(128 106) scale(.88) translate(-128 -131)';

const pageL = 'M48 84Q90 66 128 92V196Q90 172 48 188Z';
const pageR = 'M128 92Q166 66 208 84V150L178 182Q150 176 128 196Z';
const flap = 'M208 150L178 182L170 152.5Z';

const staticSvg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="256" height="256">${defs}${bgLayer}
	<g transform="${place}">
		<path d="${pageL}" fill="#fff" opacity=".97"/>
		<path d="${pageR}" fill="#fff" opacity=".72"/>
		<path d="${flap}" fill="url(#flap)"/>
		<path d="M128 92V196" stroke="#4f46e5" stroke-opacity=".18" stroke-width="2"/>
	</g>${tag}
</svg>
`;

const css = `
		* { transform-box: view-box; }
		.sheet { animation: turn 2.8s infinite; }
		@keyframes turn {
			0%, 14% { d: path("${pageR}"); opacity: 1; animation-timing-function: cubic-bezier(.45,0,.55,1); }
			30% { d: path("M128 92Q168 60 200 70L188 128L150 168Q138 178 128 196Z"); animation-timing-function: linear; }
			42% { d: path("M128 92Q138 52 146 44L142 108L138 160Q133 178 128 196Z"); animation-timing-function: linear; }
			54% { d: path("M128 92Q98 54 66 62L62 126L76 170Q104 172 128 196Z"); animation-timing-function: cubic-bezier(.3,0,.4,1); }
			66%, 86% { d: path("${pageL}"); opacity: 1; }
			96%, 100% { d: path("${pageL}"); opacity: 0; }
		}
		.face { animation: face 2.8s infinite; }
		@keyframes face {
			0%, 14% { fill: #d6cdf9; }
			40% { fill: #b9acf4; }
			44% { fill: #e9e5ff; }
			66%, 100% { fill: #fbfaff; }
		}
		.curl { animation: curl 2.8s infinite; }
		@keyframes curl { 0%, 14% { opacity: 1; } 20%, 100% { opacity: 0; } }
		.shade-r { animation: shade-r 2.8s infinite; }
		@keyframes shade-r { 0%, 14% { opacity: 0; } 34% { opacity: .55; } 50%, 100% { opacity: 0; } }
		.shade-l { animation: shade-l 2.8s infinite; }
		@keyframes shade-l { 0%, 54% { opacity: 0; } 66% { opacity: .5; } 84%, 100% { opacity: 0; } }
		.book { transform-origin: 128px 190px; animation: settle 2.8s infinite; }
		@keyframes settle {
			0%, 62% { transform: scale(1); }
			68% { transform: scale(1.035, .975); }
			76% { transform: scale(.995, 1.01); }
			84%, 100% { transform: scale(1); }
		}
		.trail { stroke-dasharray: 120; animation: trail 2.8s infinite; }
		@keyframes trail {
			0%, 20% { stroke-dashoffset: 120; opacity: 0; }
			30% { opacity: .9; }
			54% { stroke-dashoffset: 0; opacity: .9; }
			66%, 100% { stroke-dashoffset: -120; opacity: 0; }
		}
		/* the PDF tag gives a small hop when the page lands */
		.tag { transform-origin: 172px 182px; animation: hop 2.8s infinite; }
		@keyframes hop {
			0%, 62% { transform: scale(1); }
			70% { transform: scale(1.09); }
			80%, 100% { transform: scale(1); }
		}`;

const animSvg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" data-duration="2800">
	<style>${css}
	</style>${defs}${bgLayer}
	<g transform="${place}">
		<g class="book">
			<path class="trail" d="M196 64Q128 6 60 64" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-opacity=".7"/>
			<path d="${pageL}" fill="#fff" opacity=".97"/>
			<path class="shade-l" d="${pageL}" fill="url(#shL)"/>
			<path d="${pageR}" fill="#fff" opacity=".72"/>
			<path class="shade-r" d="${pageR}" fill="url(#shR)"/>
			<path d="${flap}" fill="url(#flap)"/>
			<g class="face"><path class="sheet" d="${pageR}"/></g>
			<path class="curl" d="${flap}" fill="url(#flap)"/>
			<path d="M128 92V196" stroke="#4f46e5" stroke-opacity=".18" stroke-width="2"/>
		</g>
	</g>
	<g class="tag">${tag}
	</g>
</svg>
`;

fs.writeFileSync(path.join(__dirname, 'icon.svg'), staticSvg);
fs.writeFileSync(path.join(__dirname, 'icon-animated.svg'), animSvg);
console.log('icon.svg, icon-animated.svg');
