import {spawnSync} from 'node:child_process';
import path from 'node:path';import {fileURLToPath} from 'node:url';
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..');const php='C:/xampp/php/php.exe';const base='http://127.0.0.1/sipensa-rspi/';let checks=0;
function run(...args){const p=spawnSync(php,[path.join(root,'tests/live-smoke.php'),...args],{encoding:'utf8',windowsHide:true});if(p.error)throw p.error;if(p.status!==0)throw new Error(p.stderr);return p.stdout;}
function check(ok,msg){if(!ok)throw new Error(msg);checks++;console.log('PASS '+msg);}
let cookie='',csrf='';async function call(route,method='GET',body=null){const h={Cookie:cookie};if(body){h['Content-Type']='application/json';h['X-CSRF-Token']=csrf;}const r=await fetch(base+'api.php/v1/'+route,{method,headers:h,body:body?JSON.stringify(body):null});if(r.headers.get('set-cookie'))cookie=r.headers.get('set-cookie').split(';')[0];return {status:r.status,...await r.json()};}
try{
 const credential=JSON.parse(run());csrf=(await call('auth/csrf')).data.csrf;const login=await call('auth/login','POST',credential);check(login.success,'actual Apache login succeeds');csrf=login.data.csrf;
 const list=await call('pengajuan');check(list.success&&list.data.total===3,'actual SIMRS read returns three current records');
 for(const view of ['monitoring','pengajuan','laporan','users','audit','account','detail&id='+encodeURIComponent(list.data.rows[0].no_pengajuan)]){const r=await fetch(base+'index.php?view='+view,{headers:{Cookie:cookie}});const html=await r.text();check(r.ok&&html.includes('</html>')&&!html.includes('Layanan data sedang tidak tersedia'),'actual rendered page '+view.split('&')[0]);}
 for(const format of ['pdf','xlsx']){const r=await fetch(base+'index.php?view=laporan&export='+format,{headers:{Cookie:cookie}});const b=Buffer.from(await r.arrayBuffer());check(r.ok&&(format==='pdf'?b.subarray(0,5).toString()==='%PDF-':b.subarray(0,2).toString()==='PK'),'actual read-only report export '+format);}
 for(const file of ['.env','.ENV','.local-credentials.txt','database/schema.sql','app/bootstrap.php','storage/error.log','library/tcpdf/tcpdf.php','tests/setup.php']){check((await fetch(base+file)).status===403,'Apache protects '+file);}
 console.log('LIVE_SMOKE_OK: '+checks+' checks. SIMRS SELECT only.');
}finally{console.log(run('cleanup').trim());}
