<?php
if(PHP_SAPI!=='cli')exit;
putenv('WEB_DB_HOST=127.0.0.1');putenv('WEB_DB_NAME=sipensa_test_web');putenv('WEB_DB_USER=root');putenv('WEB_DB_PASS=');putenv('SIMRS_DB_HOST=127.0.0.1');putenv('SIMRS_DB_NAME=sipensa_test_simrs');putenv('SIMRS_DB_USER=root');putenv('SIMRS_DB_PASS=');require __DIR__.'/../app/bootstrap.php';
switch($argv[1]??''){
case 'report-orphan':
    sql(db(),"INSERT INTO tindak_lanjut_pengajuan(no_pengajuan,status_proses,status_tindak_lanjut,nilai_realisasi,updated_at) VALUES('QA-ORPHAN','Disetujui PJ','Selesai',999999.99,NOW())");
    sql(db(),"INSERT INTO validasi_pengajuan_inventaris(no_pengajuan,nik_validator,validated_at,status_validasi,jumlah_disetujui,anggaran_disetujui,catatan) VALUES('QA-ORPHAN','QA001',NOW(),'Disetujui Keuangan',1,888888.88,'Ekstensi tanpa pengajuan sumber')");break;
case 'remove-report-orphan':sql(db(),"DELETE FROM validasi_pengajuan_inventaris WHERE no_pengajuan='QA-ORPHAN'");sql(db(),"DELETE FROM tindak_lanjut_pengajuan WHERE no_pengajuan='QA-ORPHAN'");break;
case 'document-photos':
    $original=sql(db(),"SELECT * FROM lampiran_pengajuan_inventaris WHERE no_pengajuan='QA-001' AND jenis_lampiran='SURVEI_TEKNIS' LIMIT 1")->fetch();
    foreach([[400,1500,'portrait'],[1500,400,'landscape']] as [$w,$h,$label]){
        $im=imagecreatetruecolor($w,$h);imagefill($im,0,0,imagecolorallocate($im,130,185,235));imagestring($im,5,20,20,$label,imagecolorallocate($im,0,0,0));imagejpeg($im,storage_root().'/uploads/document-'.$label.'.jpg');imagedestroy($im);
    }
    for($i=0;$i<8;$i++)sql(db(),'INSERT INTO lampiran_pengajuan_inventaris(no_pengajuan,nik_uploader,jenis_lampiran,nama_file_asli,path_file,mime_type,ukuran_file,keterangan_gambar,uploaded_at) VALUES(?,?,?,?,?,?,?,?,?)',['QA-001','QA001','SURVEI_TEKNIS','Foto uji '.($i+1).'.jpg',$i===7?'../.env':($i===6?'uploads/missing.jpg':'uploads/document-'.($i%2?'landscape':'portrait').'.jpg'),'image/jpeg',100,'Foto uji '.($i+1).' — '.str_repeat('Keterangan dokumentasi yang panjang. ',4),now()]);
    sql(db('SIMRS'),"UPDATE pengajuan_inventaris SET nik_pj='QA004' WHERE no_pengajuan='QA-001'");break;
case 'progress-state':echo json_encode(sql(db(),'SELECT status_tindak_lanjut,jenis_pelaksanaan,estimasi_selesai,tgl_selesai,catatan_pj,no_referensi_pengadaan,nilai_realisasi,catatan_tindak_lanjut,version FROM tindak_lanjut_pengajuan WHERE no_pengajuan=?',[$argv[2]??'QA-001'])->fetch());break;
case 'browser-progress':
    sql(db('SIMRS'),"INSERT INTO pengajuan_inventaris SELECT 'QA-006',tanggal,nik,urgensi,latar_belakang,'Pelaksanaan parsial uji HP',spesifikasi,jumlah,harga,total,keterangan,nik_pj,'Disetujui' FROM pengajuan_inventaris WHERE no_pengajuan='QA-004'");
    sql(db(),"INSERT INTO validasi_pengajuan_inventaris(no_pengajuan,nik_validator,validated_at,status_validasi,jumlah_disetujui,anggaran_disetujui,catatan) VALUES('QA-006','QA001',NOW(),'Disetujui Sebagian',1,3500000.25,'Uji pelaksanaan HP')");break;
case 'execution-permission':
    $allowed=['TINDAK_LANJUT_UPDATE','TINDAK_LANJUT_CLOSE','LAMPIRAN_BAST_VIEW','LAMPIRAN_BAST_UPLOAD'];$selected=$argv[2]??'all';
    if($selected!=='all'&&$selected!=='none'&&!in_array($selected,$allowed,true))exit(1);
    $uid=sql(db(),"SELECT id_user FROM web_users WHERE username='execution'")->fetchColumn();sql(db(),"DELETE FROM user_permissions WHERE id_user=? AND kode_permission<>'PENGAJUAN_DETAIL_VIEW'",[$uid]);
    foreach($selected==='all'?$allowed:($selected==='none'?[]:[$selected]) as $p)sql(db(),'INSERT INTO user_permissions(id_user,kode_permission,granted_at) VALUES(?,?,?)',[$uid,$p,now()]);break;
case 'legacy-bast':
    $original=sql(db(),"SELECT * FROM lampiran_pengajuan_inventaris WHERE no_pengajuan='QA-001' AND jenis_lampiran='BUKTI_SERAH_TERIMA' LIMIT 1")->fetch();$copy='uploads/legacy-bast-qa003.jpg';
    if(!copy(storage_root().'/'.$original['path_file'],storage_root().'/'.$copy))exit(1);
    sql(db(),"INSERT INTO lampiran_pengajuan_inventaris(no_pengajuan,nik_uploader,jenis_lampiran,nama_file_asli,path_file,mime_type,ukuran_file,keterangan_gambar,uploaded_at) VALUES('QA-003',?,'BUKTI_SERAH_TERIMA',?,?,?,?,'Legacy test BAST',?)",[$original['nik_uploader'],$original['nama_file_asli'],$copy,$original['mime_type'],$original['ukuran_file'],$original['uploaded_at']]);echo json_encode(['id'=>(int)db()->lastInsertId()]);break;
case 'browser-pending-finance':
    sql(db('SIMRS'),"INSERT INTO pengajuan_inventaris SELECT 'QA-005',tanggal,nik,urgensi,latar_belakang,'Menunggu keputusan Keuangan',spesifikasi,jumlah,harga,total,keterangan,nik_pj,'Disetujui' FROM pengajuan_inventaris WHERE no_pengajuan='QA-004'");break;
case 'legacy-password-default':db()->exec('ALTER TABLE web_users ALTER COLUMN must_change_password SET DEFAULT 1');break;
case 'password-default':echo json_encode(['default'=>db()->query("SELECT COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='web_users' AND COLUMN_NAME='must_change_password'")->fetchColumn()]);break;
case 'revoke':sql(db(),"DELETE p FROM user_permissions p JOIN web_users u ON u.id_user=p.id_user WHERE u.username='viewer' AND p.kode_permission='PENGAJUAN_DETAIL_VIEW'");break;
case 'deactivate':sql(db(),"UPDATE web_users SET is_active=0 WHERE username='viewer'");break;
case 'enable-sync':file_put_contents(__DIR__.'/artifacts/sync-enabled','1');break;
case 'block-source-update':db('SIMRS')->exec("CREATE TRIGGER spsdp26_fail_update BEFORE UPDATE ON pengajuan_inventaris FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Isolated SPSDP-26 sync failure'");break;
case 'allow-source-update':db('SIMRS')->exec('DROP TRIGGER spsdp26_fail_update');break;
case 'sync-failures':echo json_encode(['failed_jobs'=>(int)db()->query("SELECT COUNT(*) FROM sync_jobs WHERE status='failed'")->fetchColumn(),'pending_jobs'=>(int)db()->query("SELECT COUNT(*) FROM sync_jobs WHERE status IN ('pending','review')")->fetchColumn()]);break;
case 'check':echo json_encode(['source_status'=>sql(db('SIMRS'),"SELECT status FROM pengajuan_inventaris WHERE no_pengajuan='QA-001'")->fetchColumn(),'local_status'=>sql(db(),"SELECT status_proses FROM tindak_lanjut_pengajuan WHERE no_pengajuan='QA-001'")->fetchColumn(),'finance_count'=>db()->query('SELECT COUNT(*) FROM validasi_pengajuan_inventaris')->fetchColumn(),'audit_count'=>db()->query('SELECT COUNT(*) FROM log_status_pengajuan')->fetchColumn()]);break;
case 'source-state':echo json_encode(['status'=>sql(db('SIMRS'),'SELECT status FROM pengajuan_inventaris WHERE no_pengajuan=?',[$argv[2]])->fetchColumn()]);break;
case 'browser-finance-sync':
    foreach(['QA-007','QA-008','QA-009'] as $id)sql(db('SIMRS'),"INSERT INTO pengajuan_inventaris SELECT ?,tanggal,nik,urgensi,latar_belakang,'Uji verifikasi dan sinkronisasi Keuangan',spesifikasi,jumlah,harga,total,keterangan,nik_pj,'Proses Pengajuan' FROM pengajuan_inventaris WHERE no_pengajuan='QA-004'",[$id]);break;
case 'tracking-overdue':
    foreach(['QA-010'=>'Sedang Diproses','QA-011'=>'Sedang Diproses','QA-012'=>'Selesai'] as $id=>$status){
        sql(db('SIMRS'),"INSERT INTO pengajuan_inventaris SELECT ?,'2026-12-01',nik,'Cito',latar_belakang,'Uji indikator keterlambatan',spesifikasi,jumlah,harga,total,keterangan,nik_pj,'Ditolak' FROM pengajuan_inventaris WHERE no_pengajuan='QA-003'",[$id]);
        sql(db(),"INSERT INTO tindak_lanjut_pengajuan(no_pengajuan,status_proses,jenis_pelaksanaan,status_tindak_lanjut,estimasi_selesai,tgl_selesai,updated_at) VALUES(?,'Disetujui PJ',?,?,?,?,NOW())",[$id,INTERNAL_EXECUTION_STATUS,$status,$id==='QA-011'?date('Y-m-d'):date('Y-m-d',strtotime('-1 day')),$status==='Selesai'?now():null]);
        sql(db(),"INSERT INTO validasi_pengajuan_inventaris SELECT ?,nik_validator,validated_at,status_validasi,jumlah_disetujui,anggaran_disetujui,catatan FROM validasi_pengajuan_inventaris WHERE no_pengajuan='QA-003'",[$id]);
    }break;
}
