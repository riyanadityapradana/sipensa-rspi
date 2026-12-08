'use strict';
const menu=document.querySelector('[data-toggle-menu]');
function toggleMenu(open){document.body.classList.toggle('menu-open',open);menu?.setAttribute('aria-expanded',String(open));}
menu?.addEventListener('click',()=>toggleMenu(!document.body.classList.contains('menu-open')));
document.querySelector('[data-close-menu]')?.addEventListener('click',()=>toggleMenu(false));
document.addEventListener('keydown',e=>{if(e.key==='Escape')toggleMenu(false);});
document.querySelectorAll('[data-password-toggle]').forEach(button=>button.addEventListener('click',()=>{const input=document.getElementById(button.dataset.passwordToggle);input.type=input.type==='password'?'text':'password';button.setAttribute('aria-label',input.type==='password'?'Tampilkan password':'Sembunyikan password');}));
document.querySelectorAll('[data-confirm]').forEach(button=>button.addEventListener('click',e=>{if(!confirm(button.dataset.confirm))e.preventDefault();}));
document.querySelectorAll('form.filters').forEach(form=>form.addEventListener('submit',e=>{const from=form.elements.from,to=form.elements.to;to.setCustomValidity('');if(from.value&&to.value&&from.value>to.value){to.setCustomValidity('Tanggal akhir harus setelah tanggal awal.');to.reportValidity();e.preventDefault();}}));
document.querySelectorAll('[data-progress-form]').forEach(form=>{
 const status=form.elements.status_tindak_lanjut;
 function updateRequirements(){const closing=status.value==='Selesai',nonBudget=form.dataset.nonbudget==='1';for(const name of ['no_referensi_pengadaan','nilai_realisasi'])if(form.elements[name])form.elements[name].required=closing&&!nonBudget;form.elements.estimasi_selesai.required=status.value==='Sedang Diproses';form.elements.catatan_tindak_lanjut.required=closing;const hint=form.querySelector('[data-progress-requirements]');if(hint)hint.textContent=closing?(nonBudget?'Lengkapi catatan pelaksanaan dan unggah minimal satu foto bukti serah terima.':'Lengkapi nomor SPK/faktur, nilai realisasi, catatan, dan minimal satu foto bukti serah terima.'):'Estimasi selesai wajib saat Sedang Diproses dan dapat dijadwalkan ulang sebelum pekerjaan ditutup.';}
 status.addEventListener('change',updateRequirements);updateRequirements();
});
const employeeSearch=document.querySelector('[data-employee-search]'),results=document.querySelector('[data-employee-results]');
document.querySelectorAll('[data-requester-picker]').forEach(picker=>{
 const input=picker.querySelector('[data-requester-search]'),value=picker.querySelector('[name=pemohon]'),clear=picker.querySelector('[data-requester-clear]');
 const dropdown=picker.querySelector('[data-requester-dropdown]'),list=picker.querySelector('[data-requester-options]'),status=picker.querySelector('[data-requester-status]');
 let timer,controller,revision=0,active=-1;
 function close(){dropdown.hidden=true;input.setAttribute('aria-expanded','false');input.removeAttribute('aria-activedescendant');active=-1;revision++;clearTimeout(timer);controller?.abort();}
 function choose(employee){value.value=employee.nik;input.value=employee.nik?employee.nama+' · '+employee.nik:'';input.setCustomValidity('');clear.hidden=!value.value;input.focus();close();}
 function highlight(index){const items=[...list.querySelectorAll('[role=option]')];if(!items.length)return;active=(index+items.length)%items.length;items.forEach((item,i)=>item.setAttribute('aria-selected',String(i===active)));input.setAttribute('aria-activedescendant',items[active].id);items[active].scrollIntoView({block:'nearest'});}
 function option(employee){const button=document.createElement('button');button.type='button';button.role='option';button.tabIndex=-1;button.id='requester-option-'+list.children.length;button.setAttribute('aria-selected','false');button.textContent=employee.nik?employee.nama+' · '+employee.nik:'Semua pemohon';button.addEventListener('mousedown',event=>event.preventDefault());button.addEventListener('click',()=>choose(employee));list.append(button);}
 async function search(query){
  clearTimeout(timer);controller?.abort();const current=++revision;active=-1;input.removeAttribute('aria-activedescendant');list.replaceChildren();option({nik:'',nama:''});dropdown.hidden=false;input.setAttribute('aria-expanded','true');status.textContent='Mencari pemohon…';
  timer=setTimeout(async()=>{controller=new AbortController();try{
   const response=await fetch('api.php/v1/laporan/pemohon?q='+encodeURIComponent(query),{signal:controller.signal});const payload=await response.json();
   if(!response.ok)throw new Error(payload.message||'Pencarian gagal.');if(current!==revision)return;
   for(const employee of payload.data)option(employee);
   status.textContent=payload.data.length?(payload.data.length===25?'Menampilkan 25 pegawai. Ketik nama atau NIK lebih lengkap.':'Ketik nama atau NIK untuk mencari pegawai.'):'Pemohon tidak ditemukan.';
  }catch(error){if(error.name!=='AbortError'&&current===revision)status.textContent='Pencarian belum tersedia. Coba kembali.';}},250);
 }
 clear.hidden=!value.value;
 input.addEventListener('focus',()=>search(value.value?'':input.value.trim()));
 input.addEventListener('input',()=>{value.value='';clear.hidden=!input.value;input.setCustomValidity(input.value.trim()?'Pilih pemohon dari daftar atau kosongkan untuk semua pemohon.':'');search(input.value.trim());});
 input.addEventListener('keydown',event=>{
  if(event.key==='ArrowDown'||event.key==='ArrowUp'){event.preventDefault();if(dropdown.hidden)search(value.value?'':input.value.trim());highlight(active+(event.key==='ArrowDown'?1:-1));}
  else if(event.key==='Enter'&&!dropdown.hidden){event.preventDefault();if(active>=0)list.children[active]?.click();}
  else if(event.key==='Escape'){event.preventDefault();close();}
  else if(event.key==='Tab')close();
 });
 clear.addEventListener('click',()=>choose({nik:'',nama:''}));
 picker.addEventListener('focusout',event=>{if(!picker.contains(event.relatedTarget))close();});
 document.addEventListener('click',event=>{if(!picker.contains(event.target))close();});
});
if(employeeSearch&&results){let timeout,controller;
employeeSearch.addEventListener('input',()=>{clearTimeout(timeout);controller?.abort();results.replaceChildren();const q=employeeSearch.value.trim();if(q.length<2)return;
timeout=setTimeout(async()=>{controller=new AbortController();try{const response=await fetch('api.php/v1/pegawai?q='+encodeURIComponent(q),{signal:controller.signal});const payload=await response.json();if(!response.ok)throw new Error(payload.message||'Pencarian gagal.');results.replaceChildren();for(const employee of payload.data){const button=document.createElement('button');button.type='button';button.textContent=employee.nik+' · '+employee.nama+' · '+employee.departemen;button.addEventListener('click',()=>{const form=employeeSearch.closest('form');form.elements.nik.value=employee.nik;form.elements.nama_tampilan.value=employee.nama;form.elements.keterangan_jabatan.value=employee.jbtn;results.replaceChildren();employeeSearch.value=employee.nama;});results.append(button);}if(!payload.data.length)results.textContent='Pegawai aktif tidak ditemukan.';}catch(error){if(error.name!=='AbortError')results.textContent='Pencarian pegawai belum tersedia. Coba kembali.';}},300);});}
