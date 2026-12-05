import {spawn,spawnSync} from 'node:child_process';
import {readFileSync,writeFileSync,mkdirSync,existsSync,unlinkSync} from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
import {inflateRawSync,inflateSync} from 'node:zlib';
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..'),php='C:/xampp/php/php.exe';
const artifacts=path.join(root,'tests/artifacts');mkdirSync(artifacts,{recursive:true});
const env={...process.env,WEB_DB_HOST:'127.0.0.1',WEB_DB_NAME:'sipensa_test_web',WEB_DB_USER:'root',WEB_DB_PASS:'',SIMRS_DB_HOST:'127.0.0.1',SIMRS_DB_NAME:'sipensa_test_simrs',SIMRS_DB_USER:'root',SIMRS_DB_PASS:'',SIMRS_SYNC_ENABLED:'0',SESSION_PATH:path.join(artifacts,'sessions'),STORAGE_PATH:path.join(artifacts,'storage')};
const configuration=spawnSync(php,[path.join(root,'tests/config-isolation.php')],{env,encoding:'utf8',windowsHide:true});if(configuration.error)throw configuration.error;if(configuration.status!==0)throw new Error(configuration.stdout+configuration.stderr);console.log(configuration.stdout.trim());
const syncFile=path.join(artifacts,'sync-enabled');if(existsSync(syncFile))unlinkSync(syncFile);
let count=0;function check(ok,msg){if(!ok)throw new Error(msg);count++;console.log('PASS '+msg);}
function control(action,...args){const p=spawnSync(php,[path.join(root,'tests/control.php'),action,...args],{env,encoding:'utf8',windowsHide:true});if(p.status!==0)throw new Error(p.stdout+p.stderr);return p.stdout;}
const setup=spawnSync(php,[path.join(root,'tests/setup.php')],{env,encoding:'utf8',windowsHide:true});if(setup.error)throw setup.error;if(!setup.stdout.includes('TEST_FIXTURES_READY'))throw new Error(setup.stdout+setup.stderr);
const base='http://127.0.0.1:8894/',server=spawn(php,['-S','127.0.0.1:8894','-t',root,path.join(root,'tests/router.php')],{env,windowsHide:true,stdio:'ignore'});
const pause=ms=>new Promise(r=>setTimeout(r,ms));let chrome,ws;
class Client{
 cookie='';csrf='';
 async call(route,method='GET',body=null,csrf=true){const headers={Cookie:this.cookie};if(csrf&&method!=='GET')headers['X-CSRF-Token']=this.csrf;if(body&&!(body instanceof FormData))headers['Content-Type']='application/json';const r=await fetch(base+'api.php/v1/'+route,{method,headers,body:body?(body instanceof FormData?body:JSON.stringify(body)):null});if(r.headers.get('set-cookie'))this.cookie=r.headers.get('set-cookie').split(';')[0];const content=await r.text();let data;try{data=JSON.parse(content);}catch{throw new Error('Invalid JSON '+content.slice(0,300));}return {status:r.status,...data};}
 async login(username='admin'){this.csrf=(await this.call('auth/csrf')).data.csrf;const r=await this.call('auth/login','POST',{username,password:'Sipensa-Test-2026!'});check(r.success,'login '+username);this.csrf=r.data.csrf;}
}
function unzip(bytes){const files={};let off=0;while(bytes.readUInt32LE(off)===0x04034b50){const method=bytes.readUInt16LE(off+8),len=bytes.readUInt32LE(off+18),n=bytes.readUInt16LE(off+26),extra=bytes.readUInt16LE(off+28);const name=bytes.subarray(off+30,off+30+n).toString();const start=off+30+n+extra;const compressed=bytes.subarray(start,start+len);files[name]=(method===8?inflateRawSync(compressed):compressed).toString();off=start+len;}return files;}
async function version(client,id='QA-001'){return (await client.call('pengajuan/'+id)).data.tindak_lanjut.version;}
async function patch(client,id,action,body){return client.call('pengajuan/'+id+'/'+action,action==='validasi-keuangan'?'POST':'PATCH',{version:await version(client,id),...body});}
async function stageVisible(client,id){const response=await fetch(base+'index.php?view=detail&id='+encodeURIComponent(id),{headers:{Cookie:client.cookie}});if(!response.ok)throw new Error('Detail page failed '+response.status);return (await response.text()).includes('id="execution-stage"');}
function pdfText(bytes){let text='';for(const stream of bytes.toString('latin1').matchAll(/stream\r?\n([\s\S]*?)\r?\nendstream/g)){try{text+=inflateSync(Buffer.from(stream[1],'latin1')).toString('latin1');}catch{text+=stream[1];}}return text;}
async function letter(client,id,name,api=false){const response=await fetch(base+(api?'api.php/v1/pengajuan/'+id+'/cetak':'index.php?view=detail&id='+id+'&export=pdf'),{headers:{Cookie:client.cookie}});const bytes=Buffer.from(await response.arrayBuffer());check(response.ok&&bytes.subarray(0,5).toString()==='%PDF-'&&response.headers.get('content-disposition')?.includes('inline')&&response.headers.get('cache-control')?.includes('no-store'),'formal PDF downloads privately: '+name);writeFileSync(path.join(artifacts,'letter-'+name+'.pdf'),bytes);return {bytes,text:pdfText(bytes)};}
try{
 for(let i=0;i<80;i++){try{if((await fetch(base)).ok)break;}catch{}await pause(100);}
 const anonymous=new Client();check((await anonymous.call('pengajuan')).status===401,'anonymous cannot list requests');
 const admin=new Client();await admin.login();
 check((await admin.call('auth/me')).data.permissions.length===15,'15 permissions loaded');
 check((await admin.call('pengajuan')).data.total===4,'source aggregation returns 4 fixture records');
 check((await anonymous.call('pengajuan/QA-001/cetak')).status===401,'anonymous cannot print formal application PDF');
 const pendingLetter=await letter(admin,'QA-001','pending');
 check(pendingLetter.text.includes('RS PENGUJIAN SIPENSA')&&pendingLetter.text.includes('Jl. Pengujian No. 32')&&pendingLetter.text.includes('uji@example.test')&&pendingLetter.text.includes('Rawat Inap'),'formal letter uses hospital settings and applicant department name');
 check(pendingLetter.text.includes('Belum dilakukan verifikasi teknis')&&pendingLetter.text.includes('Belum dilakukan validasi anggaran')&&pendingLetter.text.includes('Belum Diverifikasi')&&pendingLetter.text.includes('Belum Divalidasi'),'unverified letter explicitly describes both pending decisions');
 check(!pendingLetter.text.includes('LAMPIRAN')&&pendingLetter.text.includes('Penguji SIPENSA')&&pendingLetter.text.includes('QA001'),'pending letter has appointed PJ identity and no empty photo pages');
 check((await anonymous.call('pengajuan/unknown/cetak')).status===401&&(await admin.call('pengajuan/unknown/cetak')).status===404,'PDF endpoint validates authentication and document existence');
 check(!(await admin.call('pengajuan/QA-001')).data.tahap_pelaksanaan_terbuka&&!(await stageVisible(admin,'QA-001')),'stage 03 is not rendered before PJ and financial approval');
 check((await admin.call('pengajuan?pj=Cek%20Teknis')).data.total===0,'empty status filter never returns all data');
 check((await admin.call('pengajuan?from=2026-12-31&to=2026-01-01')).status===422,'invalid date order is rejected');
 check((await admin.call('pengajuan?from=2026-02-30')).status===422,'invalid calendar date rejected');
 check((await admin.call('pengajuan/QA-001/verifikasi-pj','PATCH',{version:0,status_proses:'Cek Teknis',catatan_pj:'Tes'},false)).status===419,'mutation requires CSRF');
 const viewer=new Client();await viewer.login('viewer');check((await viewer.call('pengajuan/QA-001/verifikasi-pj','PATCH',{version:0,status_proses:'Cek Teknis',catatan_pj:'Tes'})).status===403,'viewer cannot verify via direct API');
 check((await patch(admin,'QA-001','validasi-keuangan',{status_validasi:'Disetujui Keuangan',jumlah_disetujui:'2',anggaran_disetujui:'9000000',catatan:'Premature'})).status===422,'finance rejected before PJ approval');
 check((await patch(admin,'QA-001','verifikasi-pj',{status_proses:'Cek Teknis',catatan_pj:'Perlu pemeriksaan pompa.'})).success,'technical survey state saved locally');
 const technicalLetter=await letter(admin,'QA-001','technical',true);check(technicalLetter.text.includes('Cek Teknis')&&technicalLetter.text.includes('Perlu pemeriksaan pompa.')&&!technicalLetter.text.includes('Belum Diverifikasi'),'technical check prints recorded PJ decision and note');
 check((await patch(admin,'QA-001','verifikasi-pj',{status_proses:'Disetujui PJ',catatan_pj:'Disetujui.'})).status===409,'final PJ decision blocked with live sync disabled');
 let state=JSON.parse(control('check'));check(state.source_status==='Proses Pengajuan'&&state.local_status==='Cek Teknis','blocked sync does not change either final status');
 check((await admin.call('pengajuan/QA-001/verifikasi-pj','PATCH',{version:0,status_proses:'Cek Teknis',catatan_pj:'Stale'})).status===409,'stale form cannot overwrite newer changes');
 const finance=new Client();await finance.login('finance');check((await finance.call('pengajuan')).data.total===0,'approved-only user sees no unapproved requests');check((await finance.call('pengajuan/QA-001')).status===403,'approved-only scope applies to direct detail URL');
 check((await finance.call('pengajuan/QA-001/cetak')).status===403,'approved-only scope also applies to PDF endpoint');
 control('enable-sync');control('block-source-update');
 const failedSync=await patch(admin,'QA-001','verifikasi-pj',{status_proses:'Disetujui PJ',catatan_pj:'Penggantian pompa disetujui.'});
 check(failedSync.status===503&&failedSync.message.includes('Keputusan PJ belum disimpan'),'source update failure gives an actionable error without claiming success');
 state=JSON.parse(control('check'));check(state.source_status==='Proses Pengajuan'&&state.local_status==='Cek Teknis'&&Number(state.audit_count)===1,'failed source update rolls back local final decision and its audit');
 const journalFailure=JSON.parse(control('sync-failures'));check(journalFailure.failed_jobs===1&&journalFailure.pending_jobs===0,'failed sync is journaled and does not block a safe retry');
 control('allow-source-update');check((await patch(admin,'QA-001','verifikasi-pj',{status_proses:'Disetujui PJ',catatan_pj:'Penggantian pompa disetujui.'})).success,'PJ decision synchronizes to ISOLATED source database');
 state=JSON.parse(control('check'));check(state.source_status==='Disetujui'&&state.local_status==='Disetujui PJ','source and local decision agree');
 check(!(await stageVisible(admin,'QA-001')),'PJ approval alone does not render stage 03');
 check((await finance.call('pengajuan?pj=Ditolak%20PJ')).data.total===1,'approved-only scope overrides user-supplied filter');
 check((await patch(admin,'QA-001','validasi-keuangan',{status_validasi:'Disetujui Sebagian',jumlah_disetujui:'3',anggaran_disetujui:'5000000',catatan:'Test'})).status===422,'approved quantity cannot exceed request quantity');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'On Proses Pengerjaan',nilai_realisasi:'0',no_referensi_pengadaan:'QA-SPK',catatan_tindak_lanjut:'Test'})).status===422,'execution blocked until finance approval');
 const image=readFileSync(path.join(artifacts,'upload.png'));
 async function upload(kind,bytes=image,type='image/png',id='QA-001'){const body=new FormData();body.set('version',String(await version(admin,id)));body.set('jenis_lampiran',kind);body.set('foto',new Blob([bytes],{type}),'foto.png');body.set('keterangan_gambar','Dokumentasi uji');return admin.call('pengajuan/'+id+'/lampiran','POST',body);}
 check((await upload('BUKTI_SERAH_TERIMA')).status===422,'BAST upload is blocked before a financial decision');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'Selesai',nilai_realisasi:'0',no_referensi_pengadaan:'QA',catatan_tindak_lanjut:'Premature'})).status===422,'closure cannot bypass a missing financial decision');
 check((await upload('SURVEI_TEKNIS',Buffer.from('<?php echo 1;'), 'image/png')).status===422,'spoofed image rejected by MIME validation');
 let up=await upload('SURVEI_TEKNIS');check(up.success,'survey image is validated and re-encoded '+(up.message??''));
 let detail=(await admin.call('pengajuan/QA-001')).data;const surveyId=detail.lampiran[0].id_lampiran;
 check((await patch(admin,'QA-001','validasi-keuangan',{status_validasi:'Disetujui Sebagian',jumlah_disetujui:'1',anggaran_disetujui:'5000000.25',catatan:'Anggaran untuk satu unit.'})).success,'partial financial approval preserves decimal amount');
 check((await admin.call('pengajuan/QA-001')).data.tahap_pelaksanaan_terbuka&&await stageVisible(admin,'QA-001'),'partial financial approval opens stage 03 for an authorized user');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'On Proses Pembelian',no_referensi_pengadaan:'',nilai_realisasi:'',catatan_tindak_lanjut:''})).success,'running purchase can be saved with all three optional fields blank');
 let nullableState=JSON.parse(control('progress-state'));check(nullableState.no_referensi_pengadaan===null&&nullableState.nilai_realisasi===null&&nullableState.catatan_tindak_lanjut===null,'blank purchase fields are persisted as SQL NULL rather than zero or empty strings');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'On Proses Pengerjaan',no_referensi_pengadaan:null,nilai_realisasi:null,catatan_tindak_lanjut:null})).success,'running work accepts explicit JSON null values');
 let nullableDetail=(await admin.call('pengajuan/QA-001')).data;check(nullableDetail.tindak_lanjut.nilai_realisasi===null&&nullableDetail.logs[0].catatan_log.includes('On Proses Pengerjaan'),'nullable progress remains auditable without requiring an execution note');
 for(const badValue of ['-1','bukan-angka','1.234'])check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'On Proses Pengerjaan',nilai_realisasi:badValue})).status===422,'nonempty invalid realization is rejected: '+badValue);
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'On Proses Pembelian',no_referensi_pengadaan:'x'.repeat(101)})).status===422,'optional reference still enforces its length limit');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'On Proses Pembelian',catatan_tindak_lanjut:'x'.repeat(256)})).status===422,'optional execution note still enforces its length limit');
 const nullReportHtml=await(await fetch(base+'index.php?view=laporan&q=QA-001',{headers:{Cookie:admin.cookie}})).text();check(/<td class="numeric">—<\/td>/.test(nullReportHtml),'report displays an unfilled realization as a dash');
 let nullBook=unzip(Buffer.from(await(await fetch(base+'index.php?view=laporan&q=QA-001&export=xlsx',{headers:{Cookie:admin.cookie}})).arrayBuffer()));check(/<c r="M3" t="inlineStr"><is><t[^>]*><\/t><\/is><\/c>/.test(nullBook['xl/worksheets/sheet1.xml']),'XLSX leaves an unfilled realization cell empty');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'On Proses Pengerjaan',nilai_realisasi:'0'})).success,'a deliberately entered zero realization is accepted');
 nullableState=JSON.parse(control('progress-state'));check(nullableState.nilai_realisasi!==null&&Number(nullableState.nilai_realisasi)===0,'explicit zero remains numeric zero in the database');
 let zeroBook=unzip(Buffer.from(await(await fetch(base+'index.php?view=laporan&q=QA-001&export=xlsx',{headers:{Cookie:admin.cookie}})).arrayBuffer()));check(zeroBook['xl/worksheets/sheet1.xml'].includes('<c r="M3"><v>0</v></c>'),'XLSX distinguishes a deliberately entered zero from NULL');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'On Proses Pengerjaan',no_referensi_pengadaan:'SPK/SEMENTARA',nilai_realisasi:'125000.50',catatan_tindak_lanjut:'Catatan sementara.'})).success,'optional fields can be filled on a later running update');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'On Proses Pembelian'})).success,'status-only PATCH can update the running phase');
 nullableState=JSON.parse(control('progress-state'));check(nullableState.no_referensi_pengadaan==='SPK/SEMENTARA'&&Number(nullableState.nilai_realisasi)===125000.5&&nullableState.catatan_tindak_lanjut==='Catatan sementara.','omitted PATCH fields preserve previously entered values');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'On Proses Pengerjaan',no_referensi_pengadaan:'  ',nilai_realisasi:'  ',catatan_tindak_lanjut:'  '})).success,'explicit whitespace clears optional fields while the work is running');
 nullableState=JSON.parse(control('progress-state'));check(nullableState.no_referensi_pengadaan===null&&nullableState.nilai_realisasi===null&&nullableState.catatan_tindak_lanjut===null,'cleared running fields are stored as NULL');
 check(!(await stageVisible(viewer,'QA-001'))&&!(await stageVisible(finance,'QA-001')),'financial approval does not grant stage 03 to users without execution permissions');
 const execution=new Client();await execution.login('execution');
 for(const permission of ['TINDAK_LANJUT_UPDATE','TINDAK_LANJUT_CLOSE','LAMPIRAN_BAST_VIEW','LAMPIRAN_BAST_UPLOAD']){
  control('execution-permission',permission);const limitedDetail=(await execution.call('pengajuan/QA-001')).data;
  check(limitedDetail.tahap_pelaksanaan_terbuka&&limitedDetail.validasi_keuangan===null&&await stageVisible(execution,'QA-001'),'stage 03 works with '+permission+' without exposing financial details');
 }
 control('execution-permission','none');check(!(await execution.call('pengajuan/QA-001')).data.tahap_pelaksanaan_terbuka&&!(await stageVisible(execution,'QA-001')),'stage 03 disappears when the last execution permission is revoked');control('execution-permission','all');
 check((await upload('SURVEI_TEKNIS')).status===422,'survey attachments locked after financial validation');
 detail=(await viewer.call('pengajuan/QA-001')).data;check(detail.validasi_keuangan===null&&!JSON.stringify(detail).includes('5000000.25'),'finance details redacted for viewer');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'Selesai',nilai_realisasi:'4800000.10',no_referensi_pengadaan:'SPK/QA/001',catatan_tindak_lanjut:'Selesai'})).status===422,'cannot close without handover image');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'On Proses Pengerjaan',nilai_realisasi:'4800000.10',no_referensi_pengadaan:'SPK/QA/001',catatan_tindak_lanjut:'Pemasangan pompa sedang berlangsung.'})).success,'execution reference and actual cost saved');
 check((await upload('BUKTI_SERAH_TERIMA')).success,'handover photo uploaded');
 detail=(await admin.call('pengajuan/QA-001')).data;const bastId=detail.lampiran.find(a=>a.jenis_lampiran==='BUKTI_SERAH_TERIMA').id_lampiran;
 for(const missingField of ['no_referensi_pengadaan','nilai_realisasi','catatan_tindak_lanjut']){const closeInput={status_tindak_lanjut:'Selesai',no_referensi_pengadaan:'SPK/QA/001',nilai_realisasi:'4800000.10',catatan_tindak_lanjut:'Siap ditutup.',[missingField]:''};check((await patch(admin,'QA-001','tindak-lanjut',closeInput)).status===422,'closure still requires completed '+missingField+' after BAST is uploaded');}
 const legacyBastId=JSON.parse(control('legacy-bast')).id;
 check(!(await admin.call('pengajuan/QA-003')).data.lampiran.some(a=>a.jenis_lampiran==='BUKTI_SERAH_TERIMA')&&(await fetch(base+'file.php?id='+legacyBastId,{headers:{Cookie:admin.cookie}})).status===403,'legacy BAST metadata and direct file access are hidden before approval');
 const denied=await fetch(base+'file.php?id='+bastId,{headers:{Cookie:viewer.cookie}});check(denied.status===403,'protected photo endpoint enforces per-type permission');
 check((await fetch(base+'file.php?id='+surveyId,{headers:{Cookie:viewer.cookie}})).ok,'authorized viewer can retrieve survey photo');
 const parallelPhotos=await Promise.all(Array.from({length:12},async(_,i)=>{const id=i%2?surveyId:bastId;const response=await fetch(base+'file.php?id='+id,{headers:{Cookie:admin.cookie}});const bytes=Buffer.from(await response.arrayBuffer());return response.ok&&response.headers.get('content-type')==='image/jpeg'&&Number(response.headers.get('content-length'))===bytes.length&&bytes[0]===0xff&&bytes[1]===0xd8&&bytes.at(-2)===0xff&&bytes.at(-1)===0xd9;}));
 check(parallelPhotos.every(Boolean),'parallel survey and handover requests return complete JPEG bytes');
 check((await patch(admin,'QA-001','tindak-lanjut',{status_tindak_lanjut:'Selesai',nilai_realisasi:'4800000.10',no_referensi_pengadaan:'SPK/QA/001',catatan_tindak_lanjut:'Serah terima telah dilaksanakan.'})).success,'closure succeeds after handover evidence exists');
 check((await admin.call('pengajuan/QA-001/lampiran/'+bastId,'DELETE',{version:await version(admin),jenis_lampiran:'BUKTI_SERAH_TERIMA'})).status===422,'handover evidence cannot be deleted after closure');
 check((await patch(admin,'QA-001','verifikasi-pj',{status_proses:'Ditolak PJ',catatan_pj:'Test'})).status===422,'final PJ decision cannot be changed after finance and execution');
 const completedLetter=await letter(admin,'QA-001','completed');
 check(completedLetter.text.includes('Disetujui PJ')&&completedLetter.text.includes('Disetujui Sebagian')&&completedLetter.text.includes('5.000.000,25')&&completedLetter.text.includes('4.800.000,10')&&completedLetter.text.includes('SPK/QA/001'),'formal letter contains financial approval and final execution details');
 check(completedLetter.text.includes('DOKUMENTASI SURVEI')&&completedLetter.text.includes('BUKTI SERAH TERIMA'),'completed letter includes separate survey and handover categories');
 const restrictedLetter=await letter(viewer,'QA-001','restricted');
 check(!restrictedLetter.text.includes('5.000.000,25')&&!restrictedLetter.text.includes('BUKTI SERAH TERIMA')&&restrictedLetter.text.includes('DOKUMENTASI SURVEI')&&restrictedLetter.text.includes('Validasi anggaran sudah tercatat'),'PDF applies financial and attachment-view permissions without claiming validation is pending');
 const executionLetter=await letter(execution,'QA-001','execution');check(!executionLetter.text.includes('5.000.000,25')&&!executionLetter.text.includes('DOKUMENTASI SURVEI')&&executionLetter.text.includes('BUKTI SERAH TERIMA'),'execution-only user prints allowed BAST but cannot export restricted survey or financial data');
 control('document-photos');const photoLetter=await letter(admin,'QA-001','photos');
 check(photoLetter.text.includes('Foto uji 8')&&photoLetter.text.includes('Foto tidak tersedia')&&!photoLetter.text.includes('WEB_DB_PASS'),'multiple photo pages preserve captions and safely handle missing or out-of-storage paths');
 const report=(await admin.call('laporan/rekapitulasi')).data;check(report.rows.length===4&&report.totals.budget===5000000.25&&report.totals.actual===4800000.1,'report totals match persisted amounts');
 const reportHtml=await(await fetch(base+'index.php?view=laporan',{headers:{Cookie:admin.cookie}})).text();check(reportHtml.includes('Rp 5.000.000,25')&&reportHtml.includes('Rp 4.800.000,10'),'report UI preserves decimal amounts used by database and exports');
 check(reportHtml.includes('<h1>Laporan pengadaan</h1>')&&reportHtml.includes('dan realisasi pengadaan.')&&!/pemeliharaan/i.test(reportHtml),'report page consistently uses procurement wording');
 writeFileSync(path.join(artifacts,'report-expected.json'),JSON.stringify({ids:report.rows.map(r=>r.no_pengajuan),totals:report.totals}));
 let res=await fetch(base+'index.php?view=laporan&export=xlsx',{headers:{Cookie:admin.cookie}}),bytes=Buffer.from(await res.arrayBuffer());check(res.ok&&bytes.subarray(0,2).toString()==='PK','XLSX download is a ZIP workbook');writeFileSync(path.join(artifacts,'rekap.xlsx'),bytes);
 const spreadsheetName=res.headers.get('content-disposition');check(/Rekapitulasi_Pengadaan_\d{4}-\d{2}\.xlsx/.test(spreadsheetName),'XLSX download filename identifies procurement and the selected full month');
 const xlsx=unzip(bytes);check(Object.keys(xlsx).length===6&&xlsx['xl/worksheets/sheet1.xml'].includes('5000000.25')&&xlsx['xl/worksheets/sheet1.xml'].includes('4800000.1'),'XLSX contains financial totals and valid worksheet package');
 const workbookSheet=xlsx['xl/worksheets/sheet1.xml'];
 check(xlsx['xl/workbook.xml'].includes('sheet name="Rekapitulasi Pengadaan"')&&workbookSheet.includes('<t xml:space="preserve">Rekapitulasi Pengadaan</t>')&&!/pemeliharaan/i.test(Object.values(xlsx).join(' ')),'XLSX sheet name and first-row report title use procurement wording');
 check(workbookSheet.includes('mergeCell ref="A1:M1"')&&workbookSheet.includes('autoFilter ref="A2:M6"')&&workbookSheet.includes('topLeftCell="A3"')&&workbookSheet.includes('dimension ref="A1:M7"'),'XLSX title row preserves table filtering, freeze panes and worksheet dimensions');
 check(['J7','L7','M7'].every((cell,i)=>Number(workbookSheet.match(new RegExp('<c r="'+cell+'"[^>]*><v>([^<]+)</v>'))?.[1])===[report.totals.estimate,report.totals.budget,report.totals.actual][i]),'XLSX totals match report aggregates after the title row is inserted');
 res=await fetch(base+'index.php?view=laporan&export=pdf',{headers:{Cookie:admin.cookie}});bytes=Buffer.from(await res.arrayBuffer());check(res.ok&&bytes.subarray(0,5).toString()==='%PDF-'&&bytes.length>1500,'PDF download rendered by bundled TCPDF');writeFileSync(path.join(artifacts,'rekap.pdf'),bytes);
 check(/Rekapitulasi_Pengadaan_\d{4}-\d{2}\.pdf/.test(res.headers.get('content-disposition'))&&pdfText(bytes).includes('Rekapitulasi Pengadaan')&&!/pemeliharaan/i.test(pdfText(bytes)),'PDF heading and download filename use procurement wording');
 const apiBookResponse=await fetch(base+'api.php/v1/laporan/rekapitulasi?export=xlsx',{headers:{Cookie:admin.cookie}});check(apiBookResponse.ok&&apiBookResponse.headers.get('content-disposition')===spreadsheetName,'API and HTML report exports use the same filename');
 const emptyBook=unzip(Buffer.from(await(await fetch(base+'index.php?view=laporan&q=NO-SOURCE-RECORD&export=xlsx',{headers:{Cookie:admin.cookie}})).arrayBuffer()))['xl/worksheets/sheet1.xml'];
 check(emptyBook.includes('Rekapitulasi Pengadaan')&&emptyBook.includes('autoFilter ref="A2:M2"')&&emptyBook.includes('dimension ref="A1:M3"')&&!emptyBook.includes('QA-001'),'empty XLSX retains report title, headers and zero totals without transaction rows');
 for(const [range,suffix] of [
  ['from=2026-11-15&to=2026-12-04','2026-11-15_sd_2026-12-04'],['from=2026-12-04&to=2026-12-05','2026-12-04_sd_2026-12-05'],
  ['from=2026-12-01&to=','Mulai_2026-12-01'],['from=&to=2026-12-04','Sampai_2026-12-04'],['from=&to=','Semua_Periode']
 ]){const download=await fetch(base+'index.php?view=laporan&export=xlsx&'+range,{headers:{Cookie:admin.cookie}});check(download.ok&&download.headers.get('content-disposition').includes('Rekapitulasi_Pengadaan_'+suffix+'.xlsx'),'report filename represents the actual selected date range: '+suffix);}
 control('report-orphan');const sourceOnly=(await admin.call('laporan/rekapitulasi')).data;
 check(sourceOnly.rows.length===report.rows.length&&!sourceOnly.rows.some(r=>r.no_pengajuan==='QA-ORPHAN')&&Object.keys(report.totals).every(k=>sourceOnly.totals[k]===report.totals[k]),'extension rows without pengajuan_inventaris source never add report transactions or totals');control('remove-report-orphan');
 check((await viewer.call('laporan/rekapitulasi')).status===403,'report endpoint protected from unauthorized access');
 check((await viewer.call('laporan/rekapitulasi?export=pdf')).status===403&&(await viewer.call('laporan/rekapitulasi?export=xlsx')).status===403,'both report export formats retain their permission guard');
 // SPSDP-31: joins, combinations, summaries and both exports use the same filters.
 check((await anonymous.call('laporan/pemohon?q=QA')).status===401&&(await viewer.call('laporan/pemohon?q=QA')).status===403,'requester search requires authenticated report access');
 check((await admin.call('laporan/pemohon?q=historis')).data.some(p=>p.nik==='QA005'),'name search includes inactive historical applicants');
 check((await admin.call('laporan/pemohon?q=003')).data.some(p=>p.nik==='QA003'),'partial NIK search returns the employee');
 check((await admin.call('laporan/pemohon?q='+encodeURIComponent('%_!'))).data.length===1,'requester search treats SQL wildcard characters literally');
 check((await admin.call('laporan/pemohon?q=does-not-exist')).data.length===0,'requester lookup gives an empty result for an unknown name');
 check((await admin.call('laporan/pemohon?q='+'a'.repeat(61))).status===422,'requester lookup rejects oversized queries');
 const departmentReport=(await admin.call('laporan/rekapitulasi?departemen=RWIN')).data;
 check(departmentReport.rows.length===3&&departmentReport.totals.estimate===24000000,'department ID filters requests through applicant employee relation');
 const requesterReport=(await admin.call('laporan/rekapitulasi?pemohon=QA003')).data;
 check(requesterReport.rows.length===1&&requesterReport.rows[0].no_pengajuan==='QA-002'&&requesterReport.totals.estimate===48000000,'requester NIK alone selects only that employee requests');
 const combined='departemen=RWIN&pemohon=QA002',filtered=(await admin.call('laporan/rekapitulasi?'+combined)).data;
 check(filtered.rows.length===2&&filtered.totals.estimate===16000000&&filtered.totals.budget===5000000.25&&filtered.totals.actual===4800000.1,'combined department and requester filters preserve all three totals');
 for(const suffix of ['departemen=UPSD&pemohon=QA002','departemen=ZZZZ','pemohon=unknown',combined+'&q=not-existing',combined+'&urgensi=Emergensi',combined+'&from=2000-01-01&to=2000-01-02']){
  const emptyReport=(await admin.call('laporan/rekapitulasi?'+suffix)).data;check(emptyReport.rows.length===0&&Object.values(emptyReport.totals).every(v=>v===0),'combined filters never fall back to all rows: '+suffix);
 }
 check((await admin.call('laporan/rekapitulasi?'+combined+'&pj=Disetujui%20PJ')).data.rows.length===1,'department and requester combine with PJ status');
 const filteredHtml=await(await fetch(base+'index.php?view=laporan&'+combined,{headers:{Cookie:admin.cookie}})).text();
 check(filteredHtml.includes('Rp 16.000.000')&&filteredHtml.includes('Rp 5.000.000,25')&&filteredHtml.includes('Rp 4.800.000,10')&&filteredHtml.includes('QA-001')&&filteredHtml.includes('QA-004')&&!filteredHtml.includes('QA-002')&&!filteredHtml.includes('QA-003'),'HTML summary and transaction table agree with combined filters');
 check(filteredHtml.includes('export=pdf')&&filteredHtml.includes('export=xlsx')&&filteredHtml.includes('departemen=RWIN&amp;pemohon=QA002'),'download links retain both selected filter parameters');
 const filteredBook=unzip(Buffer.from(await(await fetch(base+'index.php?view=laporan&'+combined+'&export=xlsx',{headers:{Cookie:admin.cookie}})).arrayBuffer()))['xl/worksheets/sheet1.xml'];
 check(filteredBook.includes('QA-001')&&filteredBook.includes('QA-004')&&!filteredBook.includes('QA-002')&&!filteredBook.includes('QA-003')&&filteredBook.includes('<v>16000000</v>')&&filteredBook.includes('<v>5000000.25</v>')&&filteredBook.includes('<v>4800000.1</v>'),'XLSX uses combined filters for transaction rows and totals');
 const filteredPdf=Buffer.from(await(await fetch(base+'index.php?view=laporan&'+combined+'&export=pdf',{headers:{Cookie:admin.cookie}})).arrayBuffer());
 writeFileSync(path.join(artifacts,'rekap-filtered.pdf'),filteredPdf);writeFileSync(path.join(artifacts,'report-filtered-expected.json'),JSON.stringify({ids:filtered.rows.map(r=>r.no_pengajuan),totals:filtered.totals}));
 let pdfContent='';for(const stream of filteredPdf.toString('latin1').matchAll(/stream\r?\n([\s\S]*?)\r?\nendstream/g)){try{pdfContent+=inflateSync(Buffer.from(stream[1],'latin1')).toString('latin1');}catch{pdfContent+=stream[1];}}
 check(pdfContent.includes('QA-001')&&pdfContent.includes('QA-004')&&!pdfContent.includes('QA-002')&&!pdfContent.includes('QA-003')&&pdfContent.includes('16.000.000')&&pdfContent.includes('5.000.000,25')&&pdfContent.includes('4.800.000,10'),'PDF uses combined filters for transaction rows and all totals');
 const save={id_user:1,nik:'QA001',nama_tampilan:'Penguji Admin',username:'admin',keterangan_jabatan:'Administrator',is_active:'1',permissions:[]};check((await admin.call('users','POST',save)).status===422,'last administrator cannot remove own management permission');
 control('revoke');check((await viewer.call('pengajuan/QA-001')).status===403,'revoked permission takes effect without signing in again');check((await viewer.call('pengajuan/QA-001/cetak')).status===403,'revoked detail permission also blocks PDF immediately');control('deactivate');check((await viewer.call('auth/me')).status===401,'deactivation invalidates existing session');
 control('journal');const recovery=spawnSync(php,[path.join(root,'bin/reconcile.php'),'--apply'],{env,encoding:'utf8',windowsHide:true});check(recovery.status===0&&recovery.stdout.includes('recoverable'),'reconciliation recovers interrupted local finalize using source status');
 check((await admin.call('pengajuan/QA-004')).data.tindak_lanjut.status_proses==='Disetujui PJ','recovered job restores local PJ decision');
 check((await patch(admin,'QA-002','verifikasi-pj',{status_proses:'Ditolak PJ',catatan_pj:'Pengadaan belum diperlukan.'})).success,'PJ rejection synchronizes in isolated source');
 const rejectedPjLetter=await letter(admin,'QA-002','pj-rejected');check(rejectedPjLetter.text.includes('Ditolak PJ')&&rejectedPjLetter.text.includes('Pengadaan belum diperlukan.'),'PJ rejection is represented as a recorded decision in the letter');
 check((await patch(admin,'QA-002','validasi-keuangan',{status_validasi:'Disetujui Keuangan',jumlah_disetujui:'4',anggaran_disetujui:'48000000',catatan:'Invalid'})).status===422,'finance cannot approve a rejected PJ request');
 check((await patch(admin,'QA-003','verifikasi-pj',{status_proses:'Disetujui PJ',catatan_pj:'Perbaikan AC disetujui.'})).success,'second PJ approval succeeds');
 check((await patch(admin,'QA-003','validasi-keuangan',{status_validasi:'Ditolak Keuangan',jumlah_disetujui:'1',anggaran_disetujui:'100',catatan:'Invalid'})).status===422,'financial rejection cannot leave nonzero approved amount');
 check((await patch(admin,'QA-003','validasi-keuangan',{status_validasi:'Ditolak Keuangan',jumlah_disetujui:'0',anggaran_disetujui:'0',catatan:'Anggaran ditunda.'})).success,'financial rejection saved independently');
 const rejected=(await admin.call('pengajuan/QA-003')).data;check(!rejected.tahap_pelaksanaan_terbuka&&!(await stageVisible(admin,'QA-003'))&&!rejected.lampiran.some(a=>a.jenis_lampiran==='BUKTI_SERAH_TERIMA'),'financial rejection terminates the flow without rendering stage 03 or BAST');
 check((await upload('BUKTI_SERAH_TERIMA',image,'image/png','QA-003')).status===422,'rejected financial decision blocks BAST upload');
 check((await admin.call('pengajuan/QA-003/lampiran/'+legacyBastId,'DELETE',{version:await version(admin,'QA-003'),jenis_lampiran:'BUKTI_SERAH_TERIMA'})).status===422,'rejected financial decision blocks direct BAST deletion');
 check((await fetch(base+'file.php?id='+legacyBastId,{headers:{Cookie:admin.cookie}})).status===403,'rejected financial decision blocks direct BAST retrieval');
 check((await patch(admin,'QA-003','tindak-lanjut',{status_tindak_lanjut:'Selesai',nilai_realisasi:'0',no_referensi_pengadaan:'QA',catatan_tindak_lanjut:'Invalid'})).status===422,'rejected financial decision blocks direct closure');
 check((await admin.call('pengajuan/QA-003')).data.status==='Disetujui','financial rejection preserves source PJ approval');
 check((await patch(admin,'QA-003','tindak-lanjut',{status_tindak_lanjut:'On Proses Pembelian',nilai_realisasi:'0',no_referensi_pengadaan:'QA',catatan_tindak_lanjut:'Invalid'})).status===422,'financial rejection blocks execution');
 check((await patch(admin,'QA-004','validasi-keuangan',{status_validasi:'Disetujui Keuangan',jumlah_disetujui:'1',anggaran_disetujui:'7000000',catatan:'Invalid'})).status===422,'full financial approval requires entire requested quantity');
 check((await patch(admin,'QA-004','validasi-keuangan',{status_validasi:'Disetujui Keuangan',jumlah_disetujui:'2',anggaran_disetujui:'7000000',catatan:'Disetujui penuh.'})).success,'full financial approval saved');
 check((await admin.call('pengajuan/QA-004')).data.tahap_pelaksanaan_terbuka&&await stageVisible(admin,'QA-004'),'full financial approval opens stage 03');
 check((await execution.call('pengajuan/QA-004')).data.tahap_pelaksanaan_terbuka&&await stageVisible(execution,'QA-004'),'execution user sees full-approved stage 03 without financial-view permission');
 const fullLetter=await letter(admin,'QA-004','full-approved');check(fullLetter.text.includes('Disetujui Keuangan')&&fullLetter.text.includes('7.000.000'),'full financial approval prints its recorded budget');
 const rejectedFinanceLetter=await letter(admin,'QA-003','finance-rejected');check(rejectedFinanceLetter.text.includes('Ditolak Keuangan')&&rejectedFinanceLetter.text.includes('Rp 0')&&!rejectedFinanceLetter.text.includes('BUKTI SERAH TERIMA'),'financial rejection prints zero budget without premature BAST');
 check(Number(JSON.parse(control('password-default')).default)===0,'fresh schema defaults new accounts to no forced password change');
 control('legacy-password-default');
 const create={nik:'QA002',nama_tampilan:'Penguji Baru',username:'newuser',password:'12345',keterangan_jabatan:'Pemohon',is_active:'1',permissions:['PENGAJUAN_QUEUE_VIEW']};
 check((await admin.call('users','POST',{...create,nik:'MISSING'})).status===422,'account cannot refer to nonexistent SIMRS employee');
 check((await admin.call('users','POST',{...create,password:'1234'})).status===422,'user creation rejects passwords shorter than 5 characters');
 check((await admin.call('users','POST',create)).success,'new user and permissions persist');
 const newUser=new Client();newUser.csrf=(await newUser.call('auth/csrf')).data.csrf;const firstLogin=await newUser.call('auth/login','POST',{username:'newuser',password:'12345'});check(firstLogin.success,'new user can sign in with a 5-digit password');newUser.csrf=firstLogin.data.csrf;
 check(Number((await newUser.call('auth/me')).data.must_change_password)===0,'user creation explicitly disables forced password change even with a legacy database default');
 check((await newUser.call('pengajuan')).data.total===4,'new account can access permitted API immediately after first login');
 const firstPage=await fetch(base+'index.php',{headers:{Cookie:newUser.cookie}});const firstPageHtml=await firstPage.text();check(firstPage.ok&&firstPageHtml.includes('Daftar pengajuan')&&!firstPageHtml.includes('Ganti password awal terlebih dahulu'),'new account opens its permitted web page without password-change lock');
 check((await newUser.call('auth/password','POST',{current_password:'12345',new_password:'1234',confirm_password:'1234'})).status===422,'password change rejects 4 characters');
 check((await newUser.call('auth/password','POST',{current_password:'12345',new_password:'aB3!x',confirm_password:'aB3!y'})).status===422,'5-character password still requires matching confirmation');
 check((await newUser.call('auth/password','POST',{current_password:'12345',new_password:'x'.repeat(129),confirm_password:'x'.repeat(129)})).status===422,'password change still enforces the upper length bound');
 check((await newUser.call('auth/password','POST',{current_password:'12345',new_password:'aB3!x',confirm_password:'aB3!x'})).success,'new user can still voluntarily change to a 5-character mixed password');newUser.csrf=(await newUser.call('auth/csrf')).data.csrf;
 const verifyNewPassword=new Client();verifyNewPassword.csrf=(await verifyNewPassword.call('auth/csrf')).data.csrf;check((await verifyNewPassword.call('auth/login','POST',{username:'newuser',password:'aB3!x'})).success,'changed 5-character password is persisted and can authenticate');
 check((await newUser.call('pengajuan')).data.total===4,'new account access matches selected permission');
 check((await newUser.call('pengajuan/QA-001')).status===403,'list permission does not grant detail permission');
 const userRows=(await admin.call('users')).data;const newId=userRows.find(u=>u.username==='newuser').id_user;
 check((await admin.call('users','POST',{...create,id_user:newId,password:''})).success,'editing an existing user allows an empty password to keep the current one');
 check((await newUser.call('auth/me')).success,'empty password on user edit does not invalidate the existing session');
 check((await admin.call('users','POST',{...create,id_user:newId,password:'1234'})).status===422,'administrator reset rejects fewer than 5 characters');
 check((await admin.call('users','POST',{...create,id_user:newId,password:'98765'})).success,'administrator resets password to 5 digits');
 check((await newUser.call('auth/me')).status===401,'password reset invalidates existing sessions');
 const verifyReset=new Client();verifyReset.csrf=(await verifyReset.call('auth/csrf')).data.csrf;check((await verifyReset.call('auth/login','POST',{username:'newuser',password:'98765'})).success,'reset 5-digit password can authenticate');
 check(Number((await verifyReset.call('auth/me')).data.must_change_password)===1&&(await verifyReset.call('pengajuan')).status===403,'explicit administrator reset still honors its password-change flag');
 function migratePasswordDefault(...args){const p=spawnSync(php,[path.join(root,'bin/migrate-password-default.php'),...args],{env,encoding:'utf8',windowsHide:true});if(p.error)throw p.error;if(p.status!==0)throw new Error(p.stdout+p.stderr);return JSON.parse(p.stdout);}
 const migrationCheck=migratePasswordDefault('--check');check(migrationCheck.default_before==='1'&&migrationCheck.default_after==='1'&&!migrationCheck.schema_changed,'password default migration check leaves legacy schema unchanged');
 const migrated=migratePasswordDefault('--apply');check(migrated.default_before==='1'&&migrated.default_after==='0'&&migrated.schema_changed&&migrated.existing_accounts_updated===0,'migration changes only the default for future accounts');
 check(!migratePasswordDefault('--apply').schema_changed,'password default migration is idempotent');
 check(Number((await verifyReset.call('auth/me')).data.must_change_password)===1,'migration preserves existing explicit password-change requirements');
 const limited=new Client();limited.csrf=(await limited.call('auth/csrf')).data.csrf;for(let i=0;i<5;i++)await limited.call('auth/login','POST',{username:'wrong-test',password:'incorrect'});check((await limited.call('auth/login','POST',{username:'wrong-test',password:'incorrect'})).status===429,'repeated failed login is rate limited');
 for(const url of ['.env','.local-credentials.txt','app/bootstrap.php','storage/error.log','database/schema.sql']){check((await fetch(base+url)).status===403,'sensitive route protected '+url);}
 // Desktop/mobile browser verification on the same isolated test installation.
 control('browser-pending-finance');
 const importedLetter=await letter(admin,'QA-005','source-approved-only');check(importedLetter.text.includes('Belum Diverifikasi')&&importedLetter.text.includes('Disetujui'),'imported SIMRS approval alone does not fabricate a web PJ signature');
 control('browser-progress');
 check((await upload('BUKTI_SERAH_TERIMA',image,'image/png','QA-004')).success&&(await upload('BUKTI_SERAH_TERIMA',image,'image/png','QA-006')).success,'full and partial approved browser work items have valid handover evidence');
 chrome=spawn('C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--disable-gpu','--no-first-run','--no-default-browser-check','--remote-debugging-port=9349',`--user-data-dir=${path.join(artifacts,'chrome-profile')}`,'about:blank'],{windowsHide:true,stdio:'ignore'});
 let targets;for(let i=0;i<70;i++){try{targets=await(await fetch('http://127.0.0.1:9349/json/list')).json();break;}catch{}await pause(150);}if(!targets)throw new Error('Browser debugging unavailable');
 ws=new WebSocket(targets.find(t=>t.type==='page').webSocketDebuggerUrl);await new Promise(r=>ws.addEventListener('open',r,{once:true}));let seq=0;const pending=new Map(),errors=[];
 ws.addEventListener('message',e=>{const d=JSON.parse(e.data);if(d.id){const p=pending.get(d.id);pending.delete(d.id);d.error?p.reject(d.error):p.resolve(d.result);}if(d.method==='Runtime.exceptionThrown')errors.push(d.params.exceptionDetails.text);});
 const cdp=(method,params={})=>new Promise((resolve,reject)=>{const id=++seq;pending.set(id,{resolve,reject});ws.send(JSON.stringify({id,method,params}));});
 async function run(expression){const r=await cdp('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true,userGesture:true});if(r.exceptionDetails)throw new Error(JSON.stringify(r.exceptionDetails));return r.result.value;}
 async function until(expression){for(let i=0;i<100;i++){if(await run(expression))return;await pause(100);}throw new Error('Browser timeout '+expression);}
 async function navigate(route){await cdp('Page.navigate',{url:base+route});await until("document.readyState==='complete'");await pause(100);}
 async function screenshot(name){const s=await cdp('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});writeFileSync(path.join(artifacts,name+'.png'),Buffer.from(s.data,'base64'));}
 await cdp('Runtime.enable');await cdp('Page.enable');await cdp('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,mobile:false,deviceScaleFactor:1});await navigate('index.php');await until("!!document.querySelector('#login-password')");await screenshot('login-desktop');
 await run("document.querySelector('[name=username]').value='admin';document.querySelector('[name=password]').value='Sipensa-Test-2026!';document.querySelector('.login-submit').click()");await until("!!document.querySelector('.stats-grid')");check(await run("document.querySelector('h1').textContent.includes('Gambaran')"),'browser login opens monitoring dashboard');await screenshot('dashboard-desktop');
 const workbookXmlCheck=parts=>parts.every(xml=>!new DOMParser().parseFromString(xml,'application/xml').querySelector('parsererror'));
 const workbookStylesCheck=(sheet,styles)=>{const xml=new DOMParser().parseFromString(sheet,'application/xml'),styleDoc=new DOMParser().parseFromString(styles,'application/xml');return xml.querySelector('row[r="2"]').children.length===13&&[...xml.querySelectorAll('c[s]')].every(c=>Number(c.getAttribute('s'))<styleDoc.querySelector('cellXfs').children.length);};
 check(await run('('+workbookXmlCheck.toString()+')('+JSON.stringify(Object.values(xlsx))+')'),'every workbook XML part parses without errors in an independent browser XML parser');
 check(await run('('+workbookStylesCheck.toString()+')('+JSON.stringify(workbookSheet)+','+JSON.stringify(xlsx['xl/styles.xml'])+')'),'XLSX keeps 13 column headers and valid title/header/total formatting references');
 check(await run("!!document.querySelector('.sidebar-bottom p .app-credit')&&document.querySelector('.sidebar-bottom p').textContent.includes('Portal Internal Rumah Sakit')&&document.querySelector('.sidebar-bottom .app-credit').textContent==='Dibuat oleh 635.090125'&&!document.querySelector('footer .app-credit')"),'creator credit appears below Portal Internal Rumah Sakit in sidebar');
 for(const [device,width,height] of [['desktop',1440,1050],['mobile',390,844]]){
  await cdp('Emulation.setDeviceMetricsOverride',{width,height,mobile:device==='mobile',deviceScaleFactor:1});
  for(const [id,visible,label] of [['QA-005',false,'pending'],['QA-003',false,'rejected'],['QA-004',true,'full-approved'],['QA-001',true,'partial-approved']]){
   await navigate('index.php?view=detail&id='+id);check(await run("!!document.querySelector('#execution-stage')==="+visible),'stage 03 '+label+' is '+(visible?'visible':'absent')+' in '+device+' DOM');
   if(id==='QA-005'){
    check(await run("(()=>{const b=document.querySelector('.detail-status .print-request');return b?.textContent.includes('Cetak PDF')&&b.href.includes('id=QA-005')&&b.href.includes('export=pdf')&&b.target==='_blank'&&document.documentElement.scrollWidth<=innerWidth})()"),'print PDF button sits with detail statuses and fits '+device);
    if(device==='desktop')check(await run("(()=>{const row=document.querySelector('.detail-status').getBoundingClientRect(),b=document.querySelector('.print-request').getBoundingClientRect();return Math.abs(row.right-b.right)<2})()"),'desktop print PDF button aligns to the right of the status row');
    await screenshot('detail-header-pdf-'+device);
   }
   if(!visible)check(await run("!document.querySelector('[name=status_tindak_lanjut]')&&!document.querySelector('[name=jenis_lampiran][value=BUKTI_SERAH_TERIMA]')"),'hidden '+label+' stage has no execution or BAST controls on '+device);
   await run("document.querySelector('.detail-grid').scrollIntoView({block:'start'})");await screenshot('stage03-'+label+'-'+device);
  }
 }
 await cdp('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,mobile:false,deviceScaleFactor:1});
 for(const [device,id,width,height,finalValue] of [['desktop','QA-004',1440,1050,'4500000.65'],['mobile','QA-006',390,844,'3500000.10']]){
  await cdp('Emulation.setDeviceMetricsOverride',{width,height,mobile:device==='mobile',deviceScaleFactor:1});await navigate('index.php?view=detail&id='+id);
  check(await run("(()=>{const f=document.querySelector('[data-progress-form]');return !!f&&['no_referensi_pengadaan','nilai_realisasi','catatan_tindak_lanjut'].every(n=>!f.elements[n].required&&f.elements[n].value==='')})()"),'running fields start empty and optional on '+device);
  await run("document.querySelector('[data-progress-form]').requestSubmit()");await until("!!document.querySelector('.alert.success')");
  let browserState=JSON.parse(control('progress-state',id));check(browserState.status_tindak_lanjut==='On Proses Pembelian'&&browserState.no_referensi_pengadaan===null&&browserState.nilai_realisasi===null&&browserState.catatan_tindak_lanjut===null,'blank HTML progress form persists NULL values on '+device);
  await run("(()=>{const s=document.querySelector('[name=status_tindak_lanjut]');s.value='Selesai';s.dispatchEvent(new Event('change',{bubbles:true}));})()");
  check(await run("(()=>{const f=document.querySelector('[data-progress-form]');return ['no_referensi_pengadaan','nilai_realisasi','catatan_tindak_lanjut'].every(n=>f.elements[n].required)&&!f.checkValidity()})()"),'choosing Selesai requires completion fields on '+device);
  await run("(()=>{const f=document.querySelector('[data-progress-form]');f.elements.status_tindak_lanjut.value='On Proses Pengerjaan';f.elements.status_tindak_lanjut.dispatchEvent(new Event('change',{bubbles:true}));})()");check(await run("document.querySelector('[data-progress-form]').checkValidity()"),'switching back to a running status restores optional fields on '+device);
  await run("(()=>{const f=document.querySelector('[data-progress-form]');f.elements.no_referensi_pengadaan.value='SPK/SEMENTARA';f.elements.nilai_realisasi.value='100000';f.elements.catatan_tindak_lanjut.value='Pekerjaan sedang berjalan.';f.requestSubmit();})()");await until("!!document.querySelector('.alert.success')");
  check(await run("(()=>{const f=document.querySelector('[data-progress-form]');return f.elements.no_referensi_pengadaan.value==='SPK/SEMENTARA'&&f.elements.nilai_realisasi.value==='100000.00'&&f.elements.catatan_tindak_lanjut.value==='Pekerjaan sedang berjalan.'})()"),'saved running fields remain editable on '+device);
  await run("(()=>{const f=document.querySelector('[data-progress-form]');f.elements.status_tindak_lanjut.value='Selesai';f.elements.status_tindak_lanjut.dispatchEvent(new Event('change',{bubbles:true}));f.elements.no_referensi_pengadaan.value='SPK/FINAL/"+device+"';f.elements.nilai_realisasi.value='"+finalValue+"';f.elements.catatan_tindak_lanjut.value='Serah terima selesai '+"+JSON.stringify(device)+";f.requestSubmit();})()");await until("!!document.querySelector('.alert.success')");
  browserState=JSON.parse(control('progress-state',id));check(browserState.status_tindak_lanjut==='Selesai'&&browserState.no_referensi_pengadaan==='SPK/FINAL/'+device&&Number(browserState.nilai_realisasi)===Number(finalValue)&&browserState.catatan_tindak_lanjut==='Serah terima selesai '+device,'closure saves updated final details with handover evidence on '+device);
  check(await run("!document.querySelector('[data-progress-form]')&&document.documentElement.scrollWidth<=innerWidth"),'closed work is locked and fits the '+device+' viewport');
  await run("document.querySelector('#execution-stage').scrollIntoView({block:'center'})");await screenshot('nullable-progress-completed-'+device);
 }
 await cdp('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,mobile:false,deviceScaleFactor:1});
 for(const [device,width,height] of [['desktop',1440,1050],['tablet',820,1180],['mobile',390,844]]){
  await cdp('Emulation.setDeviceMetricsOverride',{width,height,mobile:device!=='desktop',deviceScaleFactor:1});await navigate('index.php?view=laporan');
  check(await run("document.querySelector('main h1').textContent==='Laporan pengadaan'&&document.title.startsWith('Laporan Pengadaan')&&document.querySelector('.page-heading p').textContent==='Bandingkan estimasi awal, pagu yang disetujui, dan realisasi pengadaan.'"),'report heading, subtitle and browser title use procurement wording on '+device);await screenshot('procurement-report-'+device);
  check(await run("(()=>{const s=document.querySelector('[name=departemen]'),names=[...s.options].slice(1).map(o=>o.textContent);return !document.querySelector('.filters [name=unit]')&&s.options[0].textContent==='Semua departemen'&&names.join('|')==='Administrasi|Rawat Inap|Sarana dan Prasarana|Unit Numerik'&&s.options[4].value==='1234'})()"),'report replaces unit code with alphabetic department names and actual IDs on '+device);
  await run("document.querySelector('[name=departemen]').value='RWIN';document.querySelector('#report-requester').focus()");await cdp('Input.insertText',{text:'003'});
  await until("[...document.querySelectorAll('[data-requester-options] [role=option]')].some(o=>o.textContent.includes('QA003'))");
  await run("[...document.querySelectorAll('[data-requester-options] [role=option]')].find(o=>o.textContent.includes('QA003')).click()");
  check(await run("document.querySelector('[name=pemohon]').value==='QA003'&&document.querySelector('#report-requester').value.includes('Penguji Akun Web')"),'search by partial NIK submits the selected NIK on '+device);
  await run("document.querySelector('#report-requester').focus();document.querySelector('#report-requester').select()");await cdp('Input.insertText',{text:'Pemohon Unit'});
  check(await run("document.querySelector('[name=pemohon]').value===''&&!document.querySelector('#report-requester').checkValidity()"),'editing a selected applicant clears stale NIK and requires a new selection on '+device);
  await until("[...document.querySelectorAll('[data-requester-options] [role=option]')].some(o=>o.textContent.includes('QA002'))");
  await run("document.querySelector('[data-requester-picker]').scrollIntoView({block:'center'})");await screenshot('report-requester-dropdown-'+device);
  if(device==='desktop')await run("for(const key of ['ArrowDown','ArrowDown','Enter'])document.querySelector('#report-requester').dispatchEvent(new KeyboardEvent('keydown',{key,bubbles:true}))");
  else await run("[...document.querySelectorAll('[data-requester-options] [role=option]')].find(o=>o.textContent.includes('QA002')).click()");
  check(await run("document.querySelector('[name=pemohon]').value==='QA002'&&document.querySelector('#report-requester').getAttribute('aria-expanded')==='false'"),'applicant name search selection closes dropdown on '+device);
  await run("document.querySelector('[name=urgensi]').value='Cito';document.querySelector('form.filters').requestSubmit()");await until("location.search.includes('pemohon=QA002')&&document.readyState==='complete'");
  check(await run("(()=>{const f=document.querySelector('form.filters'),table=document.querySelector('.table-wrap').textContent;return f.elements.departemen.value==='RWIN'&&f.elements.pemohon.value==='QA002'&&document.querySelector('#report-requester').value==='Pemohon Unit · QA002'&&table.includes('QA-001')&&!table.includes('QA-004')&&document.querySelector('.stats-grid').textContent.includes('Rp 9.000.000')})()"),'submitted filters retain labels and combine with urgency in report results on '+device);
  check(await run("[...document.querySelectorAll('.heading-actions a')].every(a=>a.href.includes('departemen=RWIN')&&a.href.includes('pemohon=QA002')&&a.href.includes('urgensi=Cito'))&&document.documentElement.scrollWidth<=innerWidth"),'export links retain all applied filters and report fits viewport on '+device);
  await run("document.querySelector('.filters').scrollIntoView({block:'start'})");await screenshot('report-filtered-'+device);
  await run("document.querySelector('[data-requester-clear]').click()");check(await run("document.querySelector('[name=pemohon]').value===''&&document.querySelector('#report-requester').value===''&&document.querySelector('#report-requester').checkValidity()"),'clear button restores all applicants on '+device);
  await run("document.querySelector('.filter-actions a').click()");await until("document.readyState==='complete'&&document.querySelector('[name=departemen]')?.value===''");
  check(await run("document.querySelector('[name=pemohon]').value===''&&document.querySelector('[name=urgensi]').value===''"),'Reset clears department, requester and other report filters on '+device);
 }
 await cdp('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,mobile:false,deviceScaleFactor:1});
 async function typePassword(name,value){await run("(()=>{const i=document.querySelector('[name="+name+"]');i.focus();i.select();})()");await cdp('Input.insertText',{text:value});}
 await navigate('index.php?view=account');
 check(await run("document.querySelector('.form-hint').textContent==='Gunakan minimal 5 karakter. Password akun ini terpisah dari SIMRS.'"),'account form displays the requested 5-character guidance');
 await typePassword('current_password','Sipensa-Test-2026!');await typePassword('new_password','1234');await typePassword('confirm_password','1234');
 check(await run("document.querySelector('[name=new_password]').validity.tooShort&&document.querySelector('[name=confirm_password]').validity.tooShort"),'browser rejects 4-character new password and confirmation');
 await typePassword('new_password','12345');await typePassword('confirm_password','12345');
 check(await run("document.querySelector('[name=new_password]').form.checkValidity()"),'browser accepts a 5-digit password on account form');
 await run("document.querySelector('[name=new_password]').form.requestSubmit()");await until("!!document.querySelector('.alert.success')");check(await run("document.querySelector('.alert.success').textContent.includes('Password berhasil diperbarui')"),'5-digit password saves through the HTML account form');
 await navigate('index.php?view=users&new=1');check(await run("document.querySelector('[name=password]').minLength===5&&document.querySelector('[name=password]').required"),'new user form requires a minimum of 5 characters');
 await run("document.querySelector('[name=nik]').value='QA003';document.querySelector('[name=nama_tampilan]').value='Penguji Akun Web';document.querySelector('[name=username]').value='webnew';document.querySelector('[name=keterangan_jabatan]').value='Staf';document.querySelector('[name=\"permissions[]\"][value=PENGAJUAN_QUEUE_VIEW]').checked=true");await typePassword('password','24680');
 await run("document.querySelector('[name=password]').form.requestSubmit()");await until("!!document.querySelector('.alert.success')");check(await run("document.querySelector('.alert.success').textContent.includes('hak akses berhasil disimpan')"),'administrator creates a new account through the HTML form');
 await navigate('index.php?view=users&edit='+newId);await typePassword('password','1234');check(await run("document.querySelector('[name=password]').validity.tooShort"),'browser rejects a 4-character administrator reset');
 await typePassword('password','xY7!z');check(await run("document.querySelector('[name=password]').form.checkValidity()"),'browser accepts a mixed 5-character administrator reset');
 await run("document.querySelector('[name=password]').form.requestSubmit()");await until("!!document.querySelector('.alert.success')");check(await run("document.querySelector('.alert.success').textContent.includes('hak akses berhasil disimpan')"),'5-character administrator reset saves through the HTML user form');
 for(const view of ['pengajuan','detail&id=QA-001','laporan','users&edit=1','audit','account']){await navigate('index.php?view='+view);check(await run("!!document.querySelector('main h1')&&!document.querySelector('.alert.danger')"),'desktop page renders '+view);check(await run('document.documentElement.scrollWidth<=innerWidth'),'desktop has no horizontal body overflow '+view);if(view.startsWith('detail'))await screenshot('detail-desktop');}
 await cdp('Emulation.setDeviceMetricsOverride',{width:390,height:844,mobile:true,deviceScaleFactor:1});
 for(const view of ['monitoring','pengajuan','detail&id=QA-001','laporan','users&edit=1','account']){await navigate('index.php?view='+view);check(await run('document.documentElement.scrollWidth<=innerWidth'),'mobile has no horizontal body overflow '+view);if(view==='monitoring')await screenshot('dashboard-mobile');}
 await run("document.querySelector('[data-toggle-menu]').click()");check(await run("document.body.classList.contains('menu-open')&&document.querySelector('[data-toggle-menu]').getAttribute('aria-expanded')==='true'"),'mobile navigation opens accessibly');await run("document.querySelector('[data-close-menu]').click()");check(await run("!document.body.classList.contains('menu-open')"),'mobile navigation closes');
 await run("document.querySelector('[name=action][value=logout]').form.requestSubmit()");await until("!!document.querySelector('#login-password')");
 await run("document.querySelector('[name=username]').value='webnew';document.querySelector('[name=password]').value='24680';document.querySelector('.login-submit').click()");await until("!!document.querySelector('main h1')&&document.querySelector('main h1').textContent==='Daftar pengajuan'");
 check(await run("!document.querySelector('[name=new_password]')&&!document.body.textContent.includes('Ganti password awal terlebih dahulu')"),'new account first browser login on mobile goes directly to its work page');
 check(await run("document.querySelectorAll('.sidebar .nav-link').length===1&&document.querySelector('.sidebar .nav-link').textContent.includes('Daftar Pengajuan')"),'new account navigation remains limited to its granted permission');
 await screenshot('new-account-first-login-mobile');await cdp('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,mobile:false,deviceScaleFactor:1});await navigate('index.php');check(await run("document.querySelector('main h1').textContent==='Daftar pengajuan'&&!document.querySelector('[name=new_password]')"),'new account also opens its work page directly on desktop');await screenshot('new-account-first-login-desktop');
 check(errors.length===0,'browser has no uncaught JavaScript errors');
 console.log('SIPENSA_TEST_OK: '+count+' checks; all writes confined to sipensa_test_web and sipensa_test_simrs.');
}finally{ws?.close();chrome?.kill();server.kill();}
