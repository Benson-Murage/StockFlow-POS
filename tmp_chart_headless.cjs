const puppeteer = require('puppeteer-core');
const path = require('path');

(async () => {
  const browser = await puppeteer.launch({
    executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    headless: 'new',
    args: ['--no-sandbox', '--disable-setuid-sandbox']
  });
  const page = await browser.newPage();
  page.on('console', m => console.log('PAGE_CONSOLE:', m.text()));
  page.on('pageerror', e => console.log('PAGE_ERROR:', e.message));
  await page.setViewport({ width: 1000, height: 800 });
  await page.goto('file://' + path.resolve('tmp_chart_test.html').replace(/\\/g,'/'), { waitUntil: 'networkidle0' });
  await new Promise(r => setTimeout(r, 2500));
  const logs = await page.evaluate(() => {
    console.log('BODY_TEXT=' + document.getElementById('root').innerText.slice(0,200));
    const out = [];
    const svg = document.querySelector('.recharts-surface');
    out.push('svg_present=' + !!svg);
    out.push('area_paths=' + document.querySelectorAll('.recharts-area-area').length);
    out.push('all_paths=' + document.querySelectorAll('path').length);
    const c = document.querySelector('[data-chart]');
    out.push('container_h=' + (c ? c.getBoundingClientRect().height : 'none'));
    out.push('container_w=' + (c ? c.getBoundingClientRect().width : 'none'));
    out.push('no_data_msg=' + (document.body.innerText.includes('No data available')));
    return out.join(' | ');
  });
  console.log('RESULT: ' + logs);
  await browser.close();
})().catch(e => { console.error(e); process.exit(1); });
