// Optional independent verification using the PDF tools documented in README.
import {createRequire} from 'node:module';
import {readFileSync,writeFileSync} from 'node:fs';
import path from 'node:path';
import {fileURLToPath,pathToFileURL} from 'node:url';
const here=path.dirname(fileURLToPath(import.meta.url)),artifacts=path.join(here,'artifacts'),modules=path.join(artifacts,'pdf-tools/node_modules');
const canvasLib=createRequire(path.join(modules,'pdfjs-dist/package.json'))('@napi-rs/canvas');
for(const key of ['DOMMatrix','ImageData','Path2D'])globalThis[key]=canvasLib[key];
const {getDocument}=await import(pathToFileURL(path.join(modules,'pdfjs-dist/legacy/build/pdf.mjs')));
let checks=0;function check(ok,label){if(!ok)throw new Error(label);checks++;console.log('PASS '+label);}
for(const suffix of ['', '-filtered', '-kind']){
const pdf=await getDocument({data:new Uint8Array(readFileSync(path.join(artifacts,'rekap'+suffix+'.pdf'))),standardFontDataUrl:path.join(modules,'pdfjs-dist/standard_fonts').replaceAll('\\','/')+'/',isEvalSupported:false}).promise;
check((await pdf.getMetadata()).info.Title==='Rekapitulasi Pengadaan','PDF document metadata uses the procurement report title '+suffix);
let text='';for(let i=1;i<=pdf.numPages;i++){const page=await pdf.getPage(i);text+=(await page.getTextContent()).items.map(item=>item.str).join(' ')+'\n';}
check(text.includes('SIPENSA-RSPI')&&text.includes('Rekapitulasi Pengadaan')&&!/pemeliharaan/i.test(text),'visible PDF heading uses procurement terminology');
const expected=JSON.parse(readFileSync(path.join(artifacts,'report'+suffix+'-expected.json'),'utf8'));
const ids=[...new Set(text.match(/\bQA-\d{3}\b/g))].sort();
check(JSON.stringify(ids)===JSON.stringify([...expected.ids].sort())&&!text.includes('QA-ORPHAN'),'PDF transaction rows exactly match the report API source snapshot '+suffix);
const money=value=>'Rp '+new Intl.NumberFormat('id-ID',{minimumFractionDigits:Math.round(value*100)%100===0?0:2,maximumFractionDigits:2}).format(value);
check(Object.values(expected.totals).every(value=>text.includes(money(value))),'PDF estimate, approved budget and realization totals match the report API');
if(expected.tracking){const normalized=text.replace(/\s+/g,' '),date=value=>value.slice(0,10).split('-').reverse().join('/');check(expected.tracking.every(s=>normalized.includes(s.jenis_pelaksanaan)&&(!s.estimasi_selesai||normalized.includes(date(s.estimasi_selesai)))&&(!s.tgl_selesai||normalized.includes(date(s.tgl_selesai)))),'method-filtered PDF preserves execution method and calendar dates from the API');}
const page=await pdf.getPage(1),viewport=page.getViewport({scale:1.6}),canvas=canvasLib.createCanvas(Math.ceil(viewport.width),Math.ceil(viewport.height));
await page.render({canvasContext:canvas.getContext('2d'),viewport}).promise;writeFileSync(path.join(artifacts,'procurement-report'+suffix+'-pdf.png'),canvas.toBuffer('image/png'));
await pdf.destroy();
}
console.log('PROCUREMENT_REPORT_PDF_OK: '+checks+' independent metadata, title, source and total checks.');
