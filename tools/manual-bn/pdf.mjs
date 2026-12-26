// Builds docs/manual-bn/user-manual-bn.pdf from docs/manual-bn/index.html. Usage: node cdp.mjs pdf.mjs
import { writeFileSync } from 'node:fs';
export default async function (p) {
  await p.goto(new URL('../../docs/manual-bn/index.html', import.meta.url).href);
  await p.sleep(1500);
  const r = await p.send('Page.printToPDF', {
    printBackground: true, preferCSSPageSize: true, displayHeaderFooter: true,
    headerTemplate: '<div></div>',
    footerTemplate: '<div style="width:100%;font-size:8px;color:#888;text-align:center;font-family:Nirmala UI,sans-serif">Space Property Management CRM · ব্যবহার নির্দেশিকা · <span class="pageNumber"></span> / <span class="totalPages"></span></div>',
  });
  if (!r.result) { console.log('fail', JSON.stringify(r).slice(0, 300)); return; }
  writeFileSync(new URL('../../docs/manual-bn/user-manual-bn.pdf', import.meta.url), Buffer.from(r.result.data, 'base64'));
  console.log('pdf ok, errors', JSON.stringify(p.errors.slice(0, 3)));
}
