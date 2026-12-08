// Optional independent PDF rendering/QR check. Dependencies live only in ignored test artifacts.
import {createRequire} from 'node:module';
import {readFileSync,writeFileSync} from 'node:fs';
import path from 'node:path';
import {fileURLToPath,pathToFileURL} from 'node:url';
const here=path.dirname(fileURLToPath(import.meta.url)),artifacts=path.join(here,'artifacts');
const require=createRequire(import.meta.url),modules=path.join(artifacts,'pdf-tools/node_modules');
// Use the same native canvas build as PDF.js to avoid crossing incompatible native objects.
const canvasLib=createRequire(path.join(modules,'pdfjs-dist/package.json'))('@napi-rs/canvas');
for(const key of ['DOMMatrix','ImageData','Path2D'])globalThis[key]=canvasLib[key];
const {getDocument}=await import(pathToFileURL(path.join(modules,'pdfjs-dist/legacy/build/pdf.mjs')).href);
const {RGBLuminanceSource,HybridBinarizer,BinaryBitmap,QRCodeReader,DecodeHintType}=require(path.join(modules,'@zxing/library'));
const jsQR=require(path.join(modules,'jsqr'));
let checks=0;function check(ok,label){if(!ok)throw new Error(label);checks++;console.log('PASS '+label);}
for(const [name,roles] of [
 ['pending',['Pengaju']],['technical',['Pengaju','Penunjang (PJ)']],
 ['completed',['Pengaju','Penunjang (PJ)','Keuangan']],['restricted',['Pengaju','Penunjang (PJ)']],
 ['execution',['Pengaju','Penunjang (PJ)']],['photos',['Pengaju','Penunjang (PJ)','Keuangan']],
 ['pj-rejected',['Pengaju','Penunjang (PJ)']],['full-approved',['Pengaju','Penunjang (PJ)','Keuangan']],
 ['finance-rejected',['Pengaju','Penunjang (PJ)','Keuangan']],['source-approved-only',['Pengaju']],
 ['nonbudget-completed-desktop',['Pengaju','Penunjang (PJ)','Keuangan']],['nonbudget-completed-mobile',['Pengaju','Penunjang (PJ)','Keuangan']],
 ['long',['Pengaju','Penunjang (PJ)','Keuangan']],['unbroken',['Pengaju','Penunjang (PJ)','Keuangan']],['newlines',['Pengaju','Penunjang (PJ)','Keuangan']]
]){
 const pdf=await getDocument({data:new Uint8Array(readFileSync(path.join(artifacts,'letter-'+name+'.pdf'))),standardFontDataUrl:path.join(modules,'pdfjs-dist/standard_fonts').replaceAll('\\','/')+'/',isEvalSupported:false}).promise;
 const found=new Map();let allText='',photoPages=0;
 for(let p=1;p<=pdf.numPages;p++){
  const page=await pdf.getPage(p),content=await page.getTextContent(),text=content.items.map(item=>item.str).join(' ');allText+=text+'\n';
  const view=page.getViewport({scale:1});
  const outOfBounds=content.items.filter(item=>item.str.trim()&&!item.str.startsWith('Powered by TCPDF')&&!(item.transform[4]>=25&&item.transform[4]+item.width<=view.width-24&&item.transform[5]>=18&&item.transform[5]<=view.height-20));
  if(outOfBounds.length)console.log(JSON.stringify(outOfBounds.map(item=>({text:item.str,x:item.transform[4],y:item.transform[5],width:item.width}))));
  check(!outOfBounds.length,'letter '+name+' page '+p+' text stays within printable page');
  const isPhoto=text.includes('LAMPIRAN DOKUMENTASI FOTO PENGAJUAN');if(isPhoto)photoPages++;
  if(p===1){
   check(['I. IDENTITAS PEMOHON','II. RINCIAN BARANG','III. RIWAYAT VERIFIKASI','IV. PENGESAHAN ELEKTRONIK'].every(title=>text.includes(title)),'all four main sections including signatures are on page one: '+name);
   check(text.includes('SURAT PENGAJUAN PENGADAAN SARANA & PRASARANA')&&!/PEMELIHARAAN|Dokumen Elektronik Terverifikasi|QR memuat|QR Code memuat/.test(text),'main title and QR labels match SPSDP-33: '+name);
  }else check(isPhoto&&!text.includes('IV. PENGESAHAN'),'all subsequent pages are photo appendices: '+name+' page '+p);
  const viewport=page.getViewport({scale:4}),canvas=canvasLib.createCanvas(Math.ceil(viewport.width),Math.ceil(viewport.height)),ctx=canvas.getContext('2d');
  await page.render({canvasContext:ctx,viewport}).promise;
  writeFileSync(path.join(artifacts,'letter-'+name+'-page-'+p+'.png'),canvas.toBuffer('image/png'));
  const rgba=ctx.getImageData(0,0,canvas.width,canvas.height).data;let outsideColor=0,logoColor=0;
  for(let i=0;i<rgba.length;i+=4){if(Math.max(rgba[i],rgba[i+1],rgba[i+2])-Math.min(rgba[i],rgba[i+1],rgba[i+2])<4)continue;const pixel=i/4,x=pixel%canvas.width,y=Math.floor(pixel/canvas.width);if(p===1&&x>=14*viewport.width/210&&x<=38*viewport.width/210&&y>=12*viewport.height/297&&y<=36*viewport.height/297)logoColor++;else outsideColor++;}
  check(outsideColor===0&&(p!==1||logoColor>0),'only hospital logo is colored; text, tables and photos are grayscale: '+name+' page '+p);
  if(p!==1)continue;
  const heading=content.items.find(item=>item.str.startsWith('Diajukan Oleh'));
  const cropTop=Math.max(0,Math.floor((view.height-heading.transform[5]+2)*4));
  const cropHeight=Math.min(Math.round(47*72/25.4*4),canvas.height-cropTop);
  const alternateCanvases=new Map();
  for(let col=0;col<3;col++){
   const x=Math.round((14+col*182/3)*viewport.width/210),w=Math.round((182/3-3)*viewport.width/210);
   const pixels=ctx.getImageData(x,cropTop,w,cropHeight).data,gray=new Uint8ClampedArray(w*cropHeight);
   let scanViewport=viewport,scanPixels=pixels,scanWidth=w,scanHeight=cropHeight,jsResult=jsQR(pixels,w,cropHeight,{inversionAttempts:'dontInvert'});
   // Camera sampling density varies. Retry a separate PDF rasterization when a
   // single resolution aliases module edges; never alter or regenerate the QR data.
   for(const scale of [3,5]){
    if(jsResult)break;
    if(!alternateCanvases.has(scale)){
     const v=page.getViewport({scale}),c=canvasLib.createCanvas(Math.ceil(v.width),Math.ceil(v.height));
     await page.render({canvasContext:c.getContext('2d'),viewport:v}).promise;alternateCanvases.set(scale,{v,c});
    }
    const {v,c}=alternateCanvases.get(scale),left=Math.round((14+col*182/3)*v.width/210),width=Math.round((182/3-3)*v.width/210),top=Math.max(0,Math.floor((view.height-heading.transform[5]+2)*scale)),height=Math.min(Math.round(47*72/25.4*scale),c.height-top);
    const alternatePixels=c.getContext('2d').getImageData(left,top,width,height).data;
    jsResult=jsQR(alternatePixels,width,height,{inversionAttempts:'dontInvert'});if(jsResult){scanViewport=v;scanPixels=alternatePixels;scanWidth=width;scanHeight=height;}
   }
   if(jsResult){
    const payload=JSON.parse(jsResult.data);found.set(payload.peran,payload);
    // Detector corners estimate a perspective quadrilateral and can overshoot by
    // part of a module even on a flat PDF. Measure the printed black extent in
    // the decoded QR region instead, retaining the four-module quiet-zone check.
    const corners=['topLeftCorner','topRightCorner','bottomLeftCorner','bottomRightCorner'].map(key=>jsResult.location[key]);
    const margin=Math.hypot(corners[0].x-corners[1].x,corners[0].y-corners[1].y)/(17+4*jsResult.version)*1.5;
    const left=Math.max(0,Math.floor(Math.min(...corners.map(p=>p.x))-margin)),right=Math.min(scanWidth-1,Math.ceil(Math.max(...corners.map(p=>p.x))+margin));
    const top=Math.max(0,Math.floor(Math.min(...corners.map(p=>p.y))-margin)),bottom=Math.min(scanHeight-1,Math.ceil(Math.max(...corners.map(p=>p.y))+margin));
    let inkLeft=scanWidth,inkRight=-1;
    for(let y=top;y<=bottom;y++)for(let x=left;x<=right;x++){const offset=(y*scanWidth+x)*4;if(scanPixels[offset]<96&&scanPixels[offset+1]<96&&scanPixels[offset+2]<96){inkLeft=Math.min(inkLeft,x);inkRight=Math.max(inkRight,x);}}
    const codeWidth=(inkRight-inkLeft+1)*210/scanViewport.width;
    const moduleWidth=codeWidth/(17+4*jsResult.version);
    const quietModules=(36-codeWidth)/(2*moduleWidth);
    check(codeWidth>=29&&codeWidth<=34&&moduleWidth>=.25&&quietModules>=3.8,'QR has sufficient physical module size and four-module quiet zone: '+name+' '+payload.peran+' '+JSON.stringify({codeWidth,moduleWidth,quietModules,version:jsResult.version,scale:scanViewport.scale}));
    continue;
   }
   for(let i=0;i<gray.length;i++)gray[i]=(pixels[i*4]+2*pixels[i*4+1]+pixels[i*4+2])/4;
   try{
    const bitmap=new BinaryBitmap(new HybridBinarizer(new RGBLuminanceSource(gray,w,cropHeight)));
    const hints=new Map([[DecodeHintType.TRY_HARDER,true]]),result=new QRCodeReader().decode(bitmap,hints);
    const payload=JSON.parse(result.getText());found.set(payload.peran,payload);
   }catch(error){if(error instanceof SyntaxError)throw error;}
  }
 }
 if(!roles.every(role=>found.has(role)))console.log(JSON.stringify({name,decoded:[...found.keys()],expected:roles}));
 check(roles.every(role=>found.has(role))&&found.size===roles.length,'letter '+name+' has exactly the expected scannable QR signatures');
 check([...found.values()].every(q=>q.aplikasi==='SIPENSA-RSPI'&&q.no_pengajuan.startsWith('QA-')&&q.nama&&q.nik&&q.keputusan&&q.waktu),'letter '+name+' QR payloads contain document, role, identity, decision and recorded time');
 if(name==='photos'){
  check(photoPages>=2&&allText.includes('Foto uji 8')&&allText.includes('Foto tidak tersedia'),'photo pagination keeps all captions and shows unavailable evidence safely');
  check(found.get('Penunjang (PJ)').nik==='QA001'&&found.get('Penunjang (PJ)').nama==='Penguji SIPENSA','PJ QR identifies the actual verifier even when the appointed PJ differs');
 }
 if(name==='technical')check(found.get('Penunjang (PJ)').keputusan==='Cek Teknis','technical-check QR records its actual decision');
 if(name==='completed')check(found.get('Keuangan').keputusan==='Disetujui Sebagian','partial financial approval QR records its actual decision');
 if(name==='pj-rejected')check(found.get('Penunjang (PJ)').keputusan==='Ditolak PJ','PJ rejection has its recorded decision in QR');
 if(name==='finance-rejected')check(found.get('Keuangan').keputusan==='Ditolak Keuangan','financial rejection has its recorded decision in QR');
 if(name==='finance-rejected')check(allText.replace(/\s+/g,' ').includes('Perbaikan / Penggantian Unit RS'),'internal replacement status is printed completely in the formal letter');
 if(name.startsWith('nonbudget-completed-')){
  check(allText.replace(/\s+/g,' ').includes('Perbaikan / Penggantian Unit RS')&&allText.includes('Estimasi:')&&allText.includes('Selesai:'),'completed nonbudget letter preserves execution method and calendar date labels: '+name);
  check(pdf.numPages===2&&photoPages===1&&allText.includes('Selesai memakai unit RS.')&&allText.includes('BUKTI SERAH TERIMA'),'rejected finance closure prints its recorded work and BAST on two pages: '+name);
  check(found.get('Keuangan').keputusan==='Ditolak Keuangan'&&found.get('Penunjang (PJ)').keputusan==='Disetujui PJ','nonbudget closure preserves the distinct PJ and finance QR decisions: '+name);
 }
 if(name==='full-approved')check(found.get('Keuangan').keputusan==='Disetujui Keuangan','full financial approval has its recorded decision in QR');
 if(name==='completed')check(pdf.numPages===2,'one survey and one handover share page two');
 if(['pending','technical','pj-rejected','full-approved','finance-rejected','source-approved-only','long','unbroken','newlines'].includes(name))check(pdf.numPages===1,'no blank or separate signature page without photos: '+name);
 if(['long','unbroken','newlines'].includes(name))check(['ENDSPEC','ENDLAT','ENDPJ','ENDFIN','ENDWORK','ENDREF'].every(marker=>allText.includes(marker)),'long content is preserved without clipping or truncation: '+name);
 console.log(JSON.stringify({document:name,pages:pdf.numPages,photoPages,qrRoles:[...found.keys()]}));await pdf.destroy();
}
console.log('DOCUMENT_PDF_QR_OK: '+checks+' independent PDF layout and QR checks.');
