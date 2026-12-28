// node banner.mjs [symbol] [color] [size] [up]: makes the banners of the plugin directory from banner-2-4x.png, in every language of T.
// It writes PNG files in the current folder. See README.md.
// The symbol goes before every point; size and up (how much to raise it) are in pixels.
import { chromium } from 'playwright-core';
import { readFileSync } from 'node:fs';
const [ , , symbol = '◆', color = '#ffc766', symbolSize = 30, up = 0, prefix = 'banner' ] = process.argv;
const picture = 'data:image/png;base64,' + readFileSync( new URL( 'banner-2-4x.png', import.meta.url ), 'base64' );
const T = {
	es: {
		tagline: 'WordPress para escritores',
		points: [ 'Un editor sin distracciones que guarda mientras escribes', 'Una sala de escritura para lo que tienes a medias', 'Al terminar, tu texto pasa al editor de bloques' ],
	},
	en: {
		tagline: 'WordPress for writers',
		points: [ 'A distraction-free editor that saves as you type', 'A Writing Room for your unfinished work', 'When you finish, your text moves to the block editor' ],
	},
};
const browser = await chromium.launch( { channel: 'chrome' } );
for ( const [ lang, { tagline, points } ] of Object.entries( T ) ) {
	const html = `<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@400..800&display=swap"><style>
body{margin:0;width:1544px;height:500px;overflow:hidden;position:relative;background:#0f0a05;font-family:'EB Garamond',serif;color:#f8f1e3}
img{position:absolute;inset:0;width:1544px;height:500px}
.shade{position:absolute;inset:0;background:linear-gradient(90deg,rgba(15,10,5,.8) 0,rgba(15,10,5,.72) 48%,rgba(15,10,5,0) 68%)}
.words{position:absolute;left:72px;top:32px;display:flex;flex-direction:column;white-space:nowrap}
.name{font-size:196px;font-weight:600;line-height:156px;letter-spacing:-.01em;margin:0 0 42px -8px}
.tagline{font-size:60px;font-weight:600;line-height:1;color:#ffc766;margin-bottom:32px}
ul{list-style:none;margin:0;padding:0;font-size:35px;font-weight:500;line-height:48px}
li{display:flex;height:48px;align-items:center;gap:12px}
b{width:38px;flex:none;text-align:center;font-weight:400;font-size:${ symbolSize }px;line-height:48px;color:${ color };position:relative;top:${ -up }px}</style>
<img src="${ picture }"><div class="shade"></div><div class="words"><div class="name">Quevedo</div><div class="tagline">${ tagline }</div><ul>${ points.map( ( p ) => `<li><b>${ symbol }</b><span>${ p }</span></li>` ).join( '' ) }</ul></div>`;
	for ( const [ size, scale ] of [ [ '1544x500', 1 ], [ '772x250', 0.5 ] ] ) {
		const page = await browser.newPage( { viewport: { width: 1544, height: 500 }, deviceScaleFactor: scale } );
		await page.setContent( html, { waitUntil: 'networkidle' } );
		await page.evaluate( () => document.fonts.ready );
		if ( 1 === scale ) {
			console.log( lang, await page.evaluate( () => ( { font: document.fonts.check( "600 60px 'EB Garamond'" ), box: document.querySelector( '.words' ).getBoundingClientRect().right, name: document.querySelector( '.name' ).getBoundingClientRect().top, end: document.querySelector( 'ul' ).getBoundingClientRect().bottom } ) ) );
		}
		await page.screenshot( { path: `${ prefix }-${ lang }-${ size }.png` } );
		await page.close();
	}
}
await browser.close();
