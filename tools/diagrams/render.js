const { chromium } = require('playwright'); const fs = require('fs'); const path = require('path');
(async () => {
  const [svgPath, pngPath, scale] = process.argv.slice(2);
  // 사용법: node render.js 그림.svg 그림.png [배율]   (playwright 필요, 글꼴은 php/static/vendor/fonts 를 쓴다)
  const svg = fs.readFileSync(svgPath, 'utf8'); const dir = path.resolve(__dirname, '../../php/static/vendor/fonts');
  const m = svg.match(/viewBox="0 0 (\d+) (\d+)"/); const w = +m[1], h = +m[2];
  const css = ['R:400', 'B:700', 'EB:800'].map(s => { const [f, wt] = s.split(':'); return `@font-face{font-family:"NanumSquareRound";font-weight:${wt};src:url("file://${dir}/NanumSquareRound${f}.woff2")}`; }).join('');
  const br = await chromium.launch(); const p = await br.newPage({ viewport: { width: w, height: h }, deviceScaleFactor: +(scale || 1) });
  await p.setContent(`<html><head><style>${css} body{margin:0;background:#fbfaf7}</style></head><body>${svg}</body></html>`);
  await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(300);
  await p.screenshot({ path: pngPath, clip: { x: 0, y: 0, width: w, height: h } }); await br.close();
})();
