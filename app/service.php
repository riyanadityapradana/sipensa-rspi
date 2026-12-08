<?php
declare(strict_types=1);
const INTERNAL_EXECUTION_STATUS='Perbaikan / Penggantian Unit RS';
const EXECUTION_TYPES=['Pembelian / Pengadaan','Pengerjaan / Jasa',INTERNAL_EXECUTION_STATUS];
const EXECUTION_STATES=['Belum Ditindaklanjuti','Sedang Diproses','Selesai'];
function employee(string $nik): array {
    $r=sql(db('SIMRS'),'SELECT nik,nama,bidang,departemen,jbtn,stts_aktif FROM pegawai WHERE nik=?',[$nik])->fetch();if(!$r)fail('NIK tidak ditemukan di SIMRS.');return $r;
}
function source_record(string $id): array {
    if($id===''||strlen($id)>20)fail('Nomor pengajuan tidak valid.');
    $r=sql(db('SIMRS'),'SELECT p.*,pem.nama AS pemohon,pem.departemen AS unit,dep.nama AS nama_departemen,pem.bidang,pj.nama AS nama_pj FROM pengajuan_inventaris p LEFT JOIN pegawai pem ON pem.nik=p.nik LEFT JOIN departemen dep ON dep.dep_id=pem.departemen LEFT JOIN pegawai pj ON pj.nik=p.nik_pj WHERE p.no_pengajuan=?',[$id])->fetch();if(!$r)fail('Pengajuan tidak ditemukan di SIMRS.',404);return $r;
}
function default_extension(array $r): array {
    $status=match($r['status']){'Disetujui'=>'Disetujui PJ','Ditolak'=>'Ditolak PJ',default=>'Menunggu Verifikasi PJ'};
    return ['no_pengajuan'=>$r['no_pengajuan'],'status_proses'=>$status,'status_tindak_lanjut'=>'Belum Ditindaklanjuti','jenis_pelaksanaan'=>null,'estimasi_selesai'=>null,'tgl_selesai'=>null,'version'=>0,'catatan_pj'=>null,'nilai_realisasi'=>null,'no_referensi_pengadaan'=>null,'catatan_tindak_lanjut'=>null,'tgl_verifikasi_pj'=>null];
}
function aggregate(array $rows): array {
    if(!$rows)return [];$ext=[];$fin=[];
    foreach(array_chunk(array_column($rows,'no_pengajuan'),300) as $ids){$in=implode(',',array_fill(0,count($ids),'?'));
        foreach(sql(db(),"SELECT * FROM tindak_lanjut_pengajuan WHERE no_pengajuan IN ($in)",$ids) as $v)$ext[$v['no_pengajuan']]=$v;
        foreach(sql(db(),"SELECT * FROM validasi_pengajuan_inventaris WHERE no_pengajuan IN ($in)",$ids) as $v)$fin[$v['no_pengajuan']]=$v;
    }
    foreach($rows as &$r){$r['tindak_lanjut']=$ext[$r['no_pengajuan']]??default_extension($r);$r['validasi_keuangan']=$fin[$r['no_pengajuan']]??null;}return $rows;
}
function approved_only(): bool {return can('PENGAJUAN_FILTER_PJ_APPROVED')&&!can('PENGAJUAN_QUEUE_VIEW');}
function ensure_record_scope(array $r): void {if(approved_only()&&$r['tindak_lanjut']['status_proses']!=='Disetujui PJ')fail('Pengajuan ini di luar cakupan akses Anda.',403);}
function execution_ready(array $r): bool {
    return ($r['tindak_lanjut']['status_proses']??null)==='Disetujui PJ'
        && in_array($r['validasi_keuangan']['status_validasi']??null,['Disetujui Keuangan','Disetujui Sebagian','Ditolak Keuangan'],true);
}
function has_execution_permission(): bool {
    foreach(['TINDAK_LANJUT_UPDATE','TINDAK_LANJUT_CLOSE','LAMPIRAN_BAST_VIEW','LAMPIRAN_BAST_UPLOAD'] as $permission)if(can($permission))return true;
    return false;
}
function record_detail(string $id): array {
    require_permission('PENGAJUAN_DETAIL_VIEW');$r=aggregate([source_record($id)])[0];ensure_record_scope($r);
    $executionReady=execution_ready($r);
    // Compute from the real financial decision before redacting financial details.
    $r['tahap_pelaksanaan_terbuka']=$executionReady&&has_execution_permission();
    $r['pelaksanaan_tanpa_anggaran']=$r['tahap_pelaksanaan_terbuka']&&($r['validasi_keuangan']['status_validasi']??null)==='Ditolak Keuangan';
    $r['lampiran']=array_values(array_filter(sql(db(),'SELECT id_lampiran,no_pengajuan,jenis_lampiran,nama_file_asli,keterangan_gambar,uploaded_at FROM lampiran_pengajuan_inventaris WHERE no_pengajuan=? ORDER BY id_lampiran',[$id])->fetchAll(),fn($a)=>$a['jenis_lampiran']==='SURVEI_TEKNIS'?can('LAMPIRAN_SURVEI_VIEW'):($executionReady&&can('LAMPIRAN_BAST_VIEW'))));
    $logs=sql(db(),'SELECT l.*,u.nama_tampilan AS nama_aktor FROM log_status_pengajuan l LEFT JOIN web_users u ON u.id_user=l.id_user_aktor WHERE l.no_pengajuan=? ORDER BY l.id_log DESC LIMIT 100',[$id])->fetchAll();
    $r['logs']=array_values(array_filter($logs,fn($l)=>can('VALIDASI_KEUANGAN_VIEW')||$l['aksi_permission']!=='VALIDASI_KEUANGAN_ACTION'));
    $r['keuangan_sudah_divalidasi']=$r['validasi_keuangan']!==null;
    if(!can('VALIDASI_KEUANGAN_VIEW')){$r['validasi_keuangan']=null;foreach($r['logs'] as &$l)$l['status_validasi']=null;}
    return $r;
}
function date_filter(string $v): string {if($v!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)||date('Y-m-d',strtotime($v))!==$v))fail('Tanggal tidak valid.');return $v;}
function filters(array $input,bool $report=false): array {
    $from=date_filter((string)($input['from']??date('Y-m-01')));$to=date_filter((string)($input['to']??date('Y-m-t')));
    if($from&&$to&&$from>$to)fail('Tanggal awal harus sebelum tanggal akhir.');
    $pj=(string)($input['pj']??'');if(!$report&&approved_only())$pj='Disetujui PJ';
    if($pj&&!in_array($pj,['Menunggu Verifikasi PJ','Cek Teknis','Disetujui PJ','Ditolak PJ'],true))fail('Status PJ tidak valid.');
    $urgency=(string)($input['urgensi']??'');if($urgency&&!in_array($urgency,['Biasa','Cito','Emergensi'],true))fail('Urgensi tidak valid.');
    $type=(string)($input['jenis_pelaksanaan']??'');if($type!==''&&!in_array($type,EXECUTION_TYPES,true))fail('Jenis pelaksanaan tidak valid.');
    return ['from'=>$from,'to'=>$to,'q'=>mb_substr(trim((string)($input['q']??'')),0,100),'pj'=>$pj,'urgensi'=>$urgency,'unit'=>mb_substr(trim((string)($input['unit']??'')),0,100),'departemen'=>text_input($input,'departemen',4),'pemohon'=>text_input($input,'pemohon',20),'jenis_pelaksanaan'=>$type,'page'=>max(1,(int)($input['page']??1))];
}
function report_departments(): array {return sql(db('SIMRS'),'SELECT dep_id,nama FROM departemen ORDER BY nama,dep_id')->fetchAll();}
function report_requesters(string $query): array {
    $query=trim($query);if(mb_strlen($query)>60)fail('Pencarian pemohon maksimal 60 karakter.');
    $where='';$args=[];
    if($query!==''){$where=" WHERE nik LIKE ? ESCAPE '!' OR nama LIKE ? ESCAPE '!'";$term='%'.strtr($query,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';$args=[$term,$term];}
    // Include inactive staff so historical applicants remain searchable.
    return sql(db('SIMRS'),'SELECT nik,nama FROM pegawai'.$where.' ORDER BY nama,nik LIMIT 25',$args)->fetchAll();
}
function source_where(array $f): array {
    $w=['1=1'];$a=[];foreach(['from'=>'>=','to'=>'<='] as $k=>$op)if($f[$k]!==''){$w[]="p.tanggal $op ?";$a[]=$f[$k];}
    if($f['q']!==''){$w[]='(p.no_pengajuan LIKE ? OR p.nama_barang LIKE ? OR pem.nama LIKE ?)';$search='%'.strtr($f['q'],['!'=>'!!','%'=>'!%','_'=>'!_']).'%';$w[count($w)-1]="(p.no_pengajuan LIKE ? ESCAPE '!' OR p.nama_barang LIKE ? ESCAPE '!' OR pem.nama LIKE ? ESCAPE '!')";array_push($a,$search,$search,$search);}
    if($f['unit']!==''){$w[]='pem.departemen=?';$a[]=$f['unit'];}if($f['urgensi']!==''){$w[]='p.urgensi=?';$a[]=$f['urgensi'];}
    if(($f['departemen']??'')!==''){$w[]='dep.dep_id=?';$a[]=$f['departemen'];}
    if(($f['pemohon']??'')!==''){$w[]='p.nik=?';$a[]=$f['pemohon'];}
    if(($f['jenis_pelaksanaan']??'')!==''){
        $ids=sql(db(),'SELECT no_pengajuan FROM tindak_lanjut_pengajuan WHERE jenis_pelaksanaan=?',[$f['jenis_pelaksanaan']])->fetchAll(PDO::FETCH_COLUMN);
        if(!$ids)$w[]='0=1';else{$w[]='p.no_pengajuan IN ('.implode(',',array_fill(0,count($ids),'?')).')';array_push($a,...$ids);}
    }
    if($f['pj']!==''){
        $ids=sql(db(),'SELECT no_pengajuan,status_proses FROM tindak_lanjut_pengajuan')->fetchAll();$matching=[];$other=[];
        foreach($ids as $i){if($i['status_proses']===$f['pj'])$matching[]=$i['no_pengajuan'];else $other[]=$i['no_pengajuan'];}
        $fallback=match($f['pj']){'Menunggu Verifikasi PJ'=>'Proses Pengajuan','Disetujui PJ'=>'Disetujui','Ditolak PJ'=>'Ditolak',default=>null};
        $parts=[];if($matching){$parts[]='p.no_pengajuan IN ('.implode(',',array_fill(0,count($matching),'?')).')';array_push($a,...$matching);}
        if($fallback!==null){$s='p.status=?';$a[]=$fallback;$all=array_column($ids,'no_pengajuan');if($all){$s.=' AND p.no_pengajuan NOT IN ('.implode(',',array_fill(0,count($all),'?')).')';array_push($a,...$all);}$parts[]='('.$s.')';}
        $w[]=$parts?'('.implode(' OR ',$parts).')':'0=1';
    }
    return [implode(' AND ',$w),$a];
}
function pengajuan_list(array $f, bool $all=false): array {
    [$where,$args]=source_where($f);$join=' FROM pengajuan_inventaris p LEFT JOIN pegawai pem ON pem.nik=p.nik LEFT JOIN departemen dep ON dep.dep_id=pem.departemen LEFT JOIN pegawai pj ON pj.nik=p.nik_pj';
    $count=(int)sql(db('SIMRS'),'SELECT COUNT(*)'.$join.' WHERE '.$where,$args)->fetchColumn();
    $pages=max(1,(int)ceil($count/15));$page=min($f['page'],$pages);$suffix=$all?'':' LIMIT 15 OFFSET '.(($page-1)*15);
    $rows=sql(db('SIMRS'),'SELECT p.*,pem.nama AS pemohon,pem.departemen AS unit,dep.nama AS nama_departemen,pem.bidang,pj.nama AS nama_pj'.$join.' WHERE '.$where.' ORDER BY p.tanggal DESC,p.no_pengajuan DESC'.$suffix,$args)->fetchAll();
    return ['rows'=>aggregate($rows),'total'=>$count,'page'=>$page,'pages'=>$pages,'filters'=>$f];
}
function redacted_rows(array $rows): array {if(!can('VALIDASI_KEUANGAN_VIEW'))foreach($rows as &$r)$r['validasi_keuangan']=null;return $rows;}
function audit(?string $id,string $permission,string $note,?array $state=null): void {
    $s=$state??($id?sql(db(),'SELECT * FROM tindak_lanjut_pengajuan WHERE no_pengajuan=?',[$id])->fetch():[]);$f=$id?sql(db(),'SELECT status_validasi FROM validasi_pengajuan_inventaris WHERE no_pengajuan=?',[$id])->fetchColumn():null;
    sql(db(),'INSERT INTO log_status_pengajuan(no_pengajuan,nik_aktor,id_user_aktor,aksi_permission,status_proses,status_validasi,status_tindak_lanjut,catatan_log,created_at) VALUES(?,?,?,?,?,?,?,?,?)',[$id,user()['nik'],user()['id_user'],$permission,$s['status_proses']??null,$f?:null,$s['status_tindak_lanjut']??null,mb_substr($note,0,255),now()]);
}
function lock_extension(array $r,array $input): array {
    $s=sql(db(),'SELECT * FROM tindak_lanjut_pengajuan WHERE no_pengajuan=? FOR UPDATE',[$r['no_pengajuan']])->fetch();
    if(!$s){$d=default_extension($r);sql(db(),'INSERT IGNORE INTO tindak_lanjut_pengajuan(no_pengajuan,status_proses,updated_at) VALUES(?,?,?)',[$r['no_pengajuan'],$d['status_proses'],now()]);$s=sql(db(),'SELECT * FROM tindak_lanjut_pengajuan WHERE no_pengajuan=? FOR UPDATE',[$r['no_pengajuan']])->fetch();}
    if((int)($input['version']??-1)!==(int)$s['version'])fail('Data telah berubah. Muat ulang detail sebelum menyimpan.',409);
    if(sql(db(),"SELECT id_job FROM sync_jobs WHERE no_pengajuan=? AND status IN ('pending','review') LIMIT 1",[$r['no_pengajuan']])->fetchColumn())fail('Pengajuan menunggu rekonsiliasi sinkronisasi. Hubungi administrator.',409);
    $r['tindak_lanjut']=$s;ensure_record_scope($r);return $s;
}
function bump(string $id): void {sql(db(),'UPDATE tindak_lanjut_pengajuan SET version=version+1,updated_at=? WHERE no_pengajuan=?',[now(),$id]);}
function mutate(string $id,string $action,array $input): void {
    $p=match($action){'pj'=>'VERIFIKASI_PJ_ACTION','finance'=>'VALIDASI_KEUANGAN_ACTION','progress'=>(($input['status_tindak_lanjut']??'')==='Selesai'?'TINDAK_LANJUT_CLOSE':'TINDAK_LANJUT_UPDATE'),'upload','delete_attachment'=>(($input['jenis_lampiran']??'')==='SURVEI_TEKNIS'?'LAMPIRAN_SURVEI_UPLOAD':'LAMPIRAN_BAST_UPLOAD'),default=>throw new AppError('Aksi tidak dikenal.',404)};
    require_permission($p);$nik=actor();employee($nik);$r=source_record($id);$web=db();$fileCreated=null;$fileDelete=null;$job=null;$remoteCommitted=false;$remote=null;
    try{
        $web->beginTransaction();$s=lock_extension($r,$input);$f=sql($web,'SELECT * FROM validasi_pengajuan_inventaris WHERE no_pengajuan=?',[$id])->fetch();
        $executionReady=execution_ready(['tindak_lanjut'=>$s,'validasi_keuangan'=>$f?:null]);
        if($action==='pj'){
            $status=(string)($input['status_proses']??'');if(!in_array($status,['Cek Teknis','Disetujui PJ','Ditolak PJ'],true))fail('Status verifikasi tidak valid.');
            if($f||$s['status_tindak_lanjut']!=='Belum Ditindaklanjuti')fail('Verifikasi dikunci setelah validasi Keuangan atau pelaksanaan.');
            if(in_array($s['status_proses'],['Disetujui PJ','Ditolak PJ'],true))fail('Keputusan PJ sudah final.');
            $note=text_input($input,'catatan_pj',255);$note=$note===''?null:$note;
            sql($web,'UPDATE tindak_lanjut_pengajuan SET status_proses=?,nik_pj_verifikator=?,catatan_pj=?,tgl_verifikasi_pj=? WHERE no_pengajuan=?',[$status,$nik,$note,now(),$id]);audit($id,$p,$note??'Verifikasi PJ: '.$status.'.');
        }elseif($action==='finance'){
            if($s['status_proses']!=='Disetujui PJ')fail('Validasi Keuangan hanya untuk pengajuan Disetujui PJ.');if($f)fail('Validasi Keuangan sudah final.');
            $decision=finance_decision($input,$r);$status=$decision['status_validasi'];$note=$decision['catatan'];
            if(env('SIMRS_SYNC_ENABLED')!=='1')fail('Sinkronisasi SIMRS belum aktif. Hubungi administrator untuk mengaktifkannya. Keputusan Keuangan belum disimpan.',409);
            if(finance_sync_missing_columns())fail('Jurnal sinkronisasi Keuangan belum siap. Jalankan php bin/migrate-finance-sync.php --apply pada server aplikasi.',409);
            $target=finance_sync_target($status);$at=now();
            // Reserve the decision and persist its complete intent while holding the local row lock.
            // This also preserves a materialized legacy source approval for crash recovery.
            sql($web,"INSERT INTO sync_jobs(no_pengajuan,nik_aktor,id_user_aktor,target_pj,target_simrs,source_status,expected_version,catatan,created_at,updated_at,sync_stage,target_finance,jumlah_disetujui,anggaran_disetujui) VALUES(?,?,?,?,?,?,?,?,?,?,'finance',?,?,?)",[$id,$nik,user()['id_user'],'Disetujui PJ',$target,$r['status'],$s['version'],$note,$at,$at,$status,$decision['jumlah_disetujui'],$decision['anggaran_disetujui']]);$job=(int)$web->lastInsertId();$web->commit();
            $web->beginTransaction();$s=sql($web,'SELECT * FROM tindak_lanjut_pengajuan WHERE no_pengajuan=? FOR UPDATE',[$id])->fetch();
            if(!$s||(int)$s['version']!==(int)$input['version']||$s['status_proses']!=='Disetujui PJ'||$s['status_tindak_lanjut']!=='Belum Ditindaklanjuti'||sql($web,"SELECT id_job FROM sync_jobs WHERE no_pengajuan=? AND status IN ('pending','review') AND id_job<>? LIMIT 1",[$id,$job])->fetchColumn()||sql($web,'SELECT no_pengajuan FROM validasi_pengajuan_inventaris WHERE no_pengajuan=?',[$id])->fetchColumn())fail('Data berubah atau sinkronisasi lain sedang berlangsung.',409);
            try{
                $remote=db('SIMRS');$engine=sql($remote,'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',['pengajuan_inventaris'])->fetchColumn();
                if(strtoupper((string)$engine)!=='INNODB')fail('Sinkronisasi Keuangan memerlukan tabel pengajuan SIMRS dengan transaksi InnoDB. Keputusan Keuangan belum disimpan.',503);
                $remote->beginTransaction();$current=sql($remote,'SELECT * FROM pengajuan_inventaris WHERE no_pengajuan=? FOR UPDATE',[$id])->fetch();
                if(!$current||$current['status']!==$r['status']||(float)$current['jumlah']!==(float)$r['jumlah'])fail('Data atau status SIMRS berubah. Muat ulang sebelum memvalidasi Keuangan.',409);
                sql($remote,'UPDATE pengajuan_inventaris SET status=? WHERE no_pengajuan=? AND status=?',[$target,$id,$r['status']]);
            }catch(PDOException $syncError){
                if(sync_is_conflict($syncError))throw new AppError('Data sedang diproses pengguna lain. Muat ulang dan coba kembali.',409,$syncError);
                error_log('[SPSDP-35] SIMRS finance sync job '.$job.' failed; SQLSTATE '.(string)$syncError->getCode());
                throw new AppError('Sinkronisasi ke SIMRS gagal. Keputusan Keuangan belum disimpan. Hubungi administrator untuk memeriksa koneksi dan izin pembaruan status SIMRS.',503,$syncError);
            }
            save_finance_decision($id,$nik,$at,$decision);audit($id,$p,$note);
        }elseif($action==='progress'){
            if(!$executionReady)fail('Pelaksanaan memerlukan persetujuan PJ dan keputusan validasi Keuangan.');if($s['status_tindak_lanjut']==='Selesai')fail('Pekerjaan sudah selesai dan dikunci.');
            if(!execution_tracking_ready())fail('Schema pelaksanaan belum siap. Jalankan php bin/migrate-execution-tracking.php --apply pada server aplikasi.',409);
            $status=(string)($input['status_tindak_lanjut']??'');if(!in_array($status,EXECUTION_STATES,true))fail('Status pelaksanaan tidak valid.');
            $nonBudget=$f['status_validasi']==='Ditolak Keuangan';
            if(array_key_exists('tgl_selesai',$input))fail('Tanggal selesai diisi otomatis oleh sistem.');
            $type=array_key_exists('jenis_pelaksanaan',$input)?$input['jenis_pelaksanaan']:($s['jenis_pelaksanaan']??null);$type=trim((string)$type);$type=$type===''?null:$type;
            if($nonBudget)$type=INTERNAL_EXECUTION_STATUS;
            if($type!==null&&!in_array($type,$nonBudget?[INTERNAL_EXECUTION_STATUS]:array_slice(EXECUTION_TYPES,0,2),true))fail('Jenis pelaksanaan tidak sesuai keputusan Keuangan.');
            if($status!=='Belum Ditindaklanjuti'&&$type===null)fail('Pilih jenis pelaksanaan sebelum memproses atau menyelesaikan pekerjaan.');
            $estimate=array_key_exists('estimasi_selesai',$input)?trim((string)($input['estimasi_selesai']??'')):($s['estimasi_selesai']??'');
            $estimate=date_filter($estimate??'');if($estimate!==''&&($estimate<$r['tanggal']||substr($estimate,0,4)<'1000'))fail('Estimasi selesai tidak boleh sebelum tanggal pengajuan.');
            if($status==='Sedang Diproses'&&$estimate==='')fail('Estimasi selesai wajib diisi saat Sedang Diproses.');
            if(!can('TINDAK_LANJUT_UPDATE')&&($type!==($s['jenis_pelaksanaan']??null)||($estimate?:null)!==($s['estimasi_selesai']??null)))fail('Perubahan metode dan estimasi memerlukan izin Perbarui progres.',403);
            if($status==='Selesai'&&!sql($web,"SELECT id_lampiran FROM lampiran_pengajuan_inventaris WHERE no_pengajuan=? AND jenis_lampiran='BUKTI_SERAH_TERIMA' LIMIT 1",[$id])->fetchColumn())fail('Unggah minimal satu bukti serah terima sebelum menutup pekerjaan.');
            $closing=$status==='Selesai';
            // Omitted PATCH fields keep their previous values; explicit blanks/null clear them.
            $values=$input+['nilai_realisasi'=>$s['nilai_realisasi'],'no_referensi_pengadaan'=>$s['no_referensi_pengadaan'],'catatan_tindak_lanjut'=>$s['catatan_tindak_lanjut']];
            $value=$nonBudget||trim((string)($values['nilai_realisasi']??''))===''?null:decimal_input($values,'nilai_realisasi');
            if($closing&&!$nonBudget&&$value===null)fail('Nilai realisasi wajib diisi saat menyelesaikan pekerjaan.');
            $ref=$nonBudget?'':text_input($values,'no_referensi_pengadaan',100,$closing);$note=text_input($values,'catatan_tindak_lanjut',255,$closing);
            $ref=$ref===''?null:$ref;$note=$note===''?null:$note;
            $completed=$closing?now():null;
            sql($web,'UPDATE tindak_lanjut_pengajuan SET jenis_pelaksanaan=?,status_tindak_lanjut=?,estimasi_selesai=?,tgl_selesai=?,nilai_realisasi=?,no_referensi_pengadaan=?,catatan_tindak_lanjut=? WHERE no_pengajuan=?',[$type,$status,$estimate?:null,$completed,$value,$ref,$note,$id]);audit($id,$p,($note??'Status pelaksanaan: '.$status.'.').' | Metode: '.($type??'—').' | Estimasi: '.($estimate?:'—'));
        }else{
            $kind=(string)($input['jenis_lampiran']??'');if(!in_array($kind,['SURVEI_TEKNIS','BUKTI_SERAH_TERIMA'],true))fail('Jenis lampiran tidak valid.');
            if($s['status_tindak_lanjut']==='Selesai'||($kind==='SURVEI_TEKNIS'&&$f))fail('Lampiran sudah dikunci pada tahap ini.');
            if($kind==='BUKTI_SERAH_TERIMA'&&!$executionReady)fail('Bukti serah terima memerlukan persetujuan PJ dan keputusan validasi Keuangan.');
            if($action==='delete_attachment'){
                $a=sql($web,'SELECT * FROM lampiran_pengajuan_inventaris WHERE id_lampiran=? AND no_pengajuan=? AND jenis_lampiran=?',[(int)($input['id_lampiran']??0),$id,$kind])->fetch();if(!$a)fail('Lampiran tidak ditemukan.',404);
                sql($web,'DELETE FROM lampiran_pengajuan_inventaris WHERE id_lampiran=?',[$a['id_lampiran']]);$fileDelete=storage_root().'/'.$a['path_file'];audit($id,$p,'Hapus lampiran '.$a['nama_file_asli']);
            }else{
                $file=$_FILES['foto']??[];if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)fail('Unggah gagal. Pilih foto maksimal 5 MB.');if($file['size']>5*1024*1024)fail('Ukuran foto maksimal 5 MB.');
                $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);if(!in_array($mime,['image/jpeg','image/png','image/webp'],true))fail('Format foto harus JPG, PNG, atau WebP.');
                $info=getimagesize($file['tmp_name']);if(!$info||$info[0]*$info[1]>20000000)fail('Dimensi gambar terlalu besar (maksimal 20 megapiksel).');
                $im=match($mime){'image/jpeg'=>@imagecreatefromjpeg($file['tmp_name']),'image/png'=>@imagecreatefrompng($file['tmp_name']),default=>@imagecreatefromwebp($file['tmp_name'])};if(!$im)fail('Berkas gambar tidak dapat dibaca.');
                $folder=storage_root().'/uploads';if(!is_dir($folder))mkdir($folder,0700,true);$path='uploads/'.bin2hex(random_bytes(20)).'.jpg';$fileCreated=storage_root().'/'.$path;
                $scaled=imagescale($im,min(2200,imagesx($im)));imagejpeg($scaled,$fileCreated,86);imagedestroy($im);imagedestroy($scaled);
                $name=mb_substr(basename((string)$file['name']),0,150);$note=text_input($input,'keterangan_gambar',200);
                sql($web,'INSERT INTO lampiran_pengajuan_inventaris(no_pengajuan,nik_uploader,jenis_lampiran,nama_file_asli,path_file,mime_type,ukuran_file,keterangan_gambar,uploaded_at) VALUES(?,?,?,?,?,?,?,?,?)',[$id,$nik,$kind,$name,$path,'image/jpeg',filesize($fileCreated),$note,now()]);audit($id,$p,'Unggah lampiran '.$name);
            }
        }
        bump($id);if($remote&&$remote->inTransaction()){$remoteCommitted=true;$remote->commit();}if($job)sql($web,"UPDATE sync_jobs SET status='applied',updated_at=? WHERE id_job=?",[now(),$job]);$web->commit();
        if($fileDelete&&is_file($fileDelete))unlink($fileDelete);
    }catch(Throwable $e){try{if($remote&&$remote->inTransaction())$remote->rollBack();}catch(Throwable $rollbackError){error_log('[SPSDP-35] SIMRS rollback could not be confirmed for job '.($job??0));}if($web->inTransaction())$web->rollBack();if($fileCreated&&is_file($fileCreated))unlink($fileCreated);
        if($job){try{sql($web,'UPDATE sync_jobs SET status=?,error_message=?,updated_at=? WHERE id_job=?',[$remoteCommitted?'pending':'failed','Perlu pemeriksaan melalui bin/reconcile.php',now(),$job]);}catch(Throwable $ignored){error_log('Cannot update sync journal '.$job);}}
        if(sync_is_conflict($e))throw new AppError('Data sedang diproses pengguna lain. Muat ulang dan coba kembali.',409,$e);
        throw $e;
    }
}
function save_user(array $input): void {
    require_permission('USER_MANAGEMENT_MANAGE');$id=(int)($input['id_user']??0);$name=text_input($input,'nama_tampilan',100,true);$username=text_input($input,'username',50,true);$nik=text_input($input,'nik',20,true);employee($nik);
    if(!preg_match('/^[A-Za-z0-9._-]{3,50}$/',$username))fail('Username harus 3–50 huruf, angka, titik, garis bawah atau tanda hubung.');
    $job=text_input($input,'keterangan_jabatan',100);$active=isset($input['is_active'])?1:0;$perms=$input['permissions']??[];if(!is_array($perms)||array_diff($perms,array_keys(permissions_catalog())))fail('Daftar permission tidak valid.');$perms=array_unique($perms);
    $pass=(string)($input['password']??'');if((!$id||$pass!=='')&&(strlen($pass)<5||strlen($pass)>128))fail('Password harus 5–128 karakter.');
    $d=db();try{$d->beginTransaction();
        // Serialize management changes to prevent removing all administrators concurrently.
        $admins=sql($d,"SELECT u.id_user FROM web_users u JOIN user_permissions p ON p.id_user=u.id_user WHERE u.is_active=1 AND p.kode_permission='USER_MANAGEMENT_MANAGE' FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
        if($id&&in_array($id,array_map('intval',$admins),true)&&count($admins)===1&&(!$active||!in_array('USER_MANAGEMENT_MANAGE',$perms,true)))fail('Minimal satu administrator aktif harus tetap tersedia.');
        if($id){if(!sql($d,'SELECT id_user FROM web_users WHERE id_user=? FOR UPDATE',[$id])->fetchColumn())fail('Akun tidak ditemukan.',404);
            sql($d,'UPDATE web_users SET nik=?,nama_tampilan=?,username=?,keterangan_jabatan=?,is_active=?,updated_at=? WHERE id_user=?',[$nik,$name,$username,$job,$active,now(),$id]);
            if($pass!=='')sql($d,'UPDATE web_users SET password_hash=?,must_change_password=1,session_version=session_version+1 WHERE id_user=?',[password_hash($pass,PASSWORD_DEFAULT),$id]);
        }else{sql($d,'INSERT INTO web_users(nik,nama_tampilan,username,password_hash,keterangan_jabatan,is_active,must_change_password,created_at,updated_at) VALUES(?,?,?,?,?,?,0,?,?)',[$nik,$name,$username,password_hash($pass,PASSWORD_DEFAULT),$job,$active,now(),now()]);$id=(int)$d->lastInsertId();}
        sql($d,'DELETE FROM user_permissions WHERE id_user=?',[$id]);foreach($perms as $p)sql($d,'INSERT INTO user_permissions VALUES(?,?,?,?)',[$id,$p,user()['nik'],now()]);audit(null,'USER_MANAGEMENT_MANAGE','Perbarui akun '.$username.'; '.count($perms).' izin');$d->commit();
    }catch(PDOException $e){if($d->inTransaction())$d->rollBack();if($e->getCode()==='23000')fail('Username atau NIK sudah digunakan.');throw $e;}catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
