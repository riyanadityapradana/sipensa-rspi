<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
// These exact database names are reserved for isolated automated tests.
putenv('WEB_DB_HOST=127.0.0.1');putenv('WEB_DB_NAME=sipensa_test_web');putenv('WEB_DB_USER=root');putenv('WEB_DB_PASS=');
putenv('SIMRS_DB_HOST=127.0.0.1');putenv('SIMRS_DB_NAME=sipensa_test_simrs');putenv('SIMRS_DB_USER=root');putenv('SIMRS_DB_PASS=');
require __DIR__.'/../app/bootstrap.php';
$server=db('WEB',true);
foreach(['sipensa_test_web','sipensa_test_simrs'] as $name){$server->exec('CREATE DATABASE IF NOT EXISTS `'.$name.'` CHARACTER SET utf8mb4');}
$web=db();$simrs=db('SIMRS');
if(in_array('--cleanup',$argv,true)){
    foreach(['sipensa_test_web','sipensa_test_simrs'] as $name)$server->exec('DROP DATABASE `'.$name.'`');echo "TEST_DATABASES_REMOVED\n";exit;
}
if($web->query('SHOW TABLES')->fetchColumn()||$simrs->query('SHOW TABLES')->fetchColumn())exit("Test databases must be empty. Run --cleanup after reviewing names.\n");
foreach(explode(';',file_get_contents(ROOT.'/database/schema.sql')) as $s)if(trim($s))$web->exec($s);
$simrs->exec("CREATE TABLE pegawai(nik varchar(20) PRIMARY KEY,nama varchar(100),bidang varchar(30),departemen varchar(50),jbtn varchar(50),stts_aktif varchar(20)) ENGINE=InnoDB");
$simrs->exec("CREATE TABLE departemen(dep_id char(4) PRIMARY KEY,nama varchar(25)) ENGINE=InnoDB");
$simrs->exec("CREATE TABLE setting(nama_instansi varchar(60),alamat_instansi varchar(150),kabupaten varchar(30),propinsi varchar(30),kontak varchar(50),email varchar(50),logo longblob) ENGINE=InnoDB");
foreach([['UPSD','Sarana dan Prasarana'],['RWIN','Rawat Inap'],['ADM','Administrasi'],['1234','Unit Numerik']] as $r)sql($simrs,'INSERT INTO departemen VALUES(?,?)',$r);
$simrs->exec("CREATE TABLE pengajuan_inventaris(no_pengajuan varchar(20) PRIMARY KEY,tanggal date,nik varchar(20),urgensi varchar(20),latar_belakang varchar(200),nama_barang varchar(100),spesifikasi varchar(200),jumlah double,harga double,total double,keterangan varchar(100),nik_pj varchar(20),status varchar(30)) ENGINE=InnoDB");
foreach([['QA001','Penguji SIPENSA','Penunjang','UPSD','Administrator','AKTIF'],['QA002','Pemohon Unit','Keperawatan','RWIN','Kepala Ruang','AKTIF'],['QA003','Penguji Akun Web','Penunjang','UPSD','Staf','AKTIF'],['QA004','Penguji Pelaksanaan','Penunjang','UPSD','Teknisi','AKTIF'],['QA005','Pemohon Historis','Keperawatan','RWIN','Staf','NONAKTIF'],['QA006','Literal %_!','Penunjang','ADM','Staf','AKTIF']] as $r)sql($simrs,'INSERT INTO pegawai VALUES(?,?,?,?,?,?)',$r);
$items=[['QA-001','Cito','Perbaikan pompa celup IPAL',2,4500000],['QA-002','Biasa','Bed pasien 3 crank',4,12000000],['QA-003','Emergensi','Perbaikan AC Ruang ICU',1,8000000],['QA-004','Biasa','Lampu tindakan LED',2,3500000]];
foreach($items as [$id,$urgency,$name,$qty,$price])sql($simrs,'INSERT INTO pengajuan_inventaris VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',[$id,date('Y-m-d'),'QA002',$urgency,'Pengujian terisolasi: sarana memerlukan perbaikan.',$name,'Spesifikasi untuk pengujian',$qty,$price,$qty*$price,'Data pengujian','QA001','Proses Pengajuan']);
sql($simrs,"UPDATE pengajuan_inventaris SET nik='QA003' WHERE no_pengajuan='QA-002'");sql($simrs,"UPDATE pengajuan_inventaris SET nik='QA005' WHERE no_pengajuan='QA-003'");
$i=0;foreach(permissions_catalog() as $code=>[$mod,$label])sql($web,'INSERT INTO master_permissions(kode_permission,nama_permission,modul,urutan) VALUES(?,?,?,?)',[$code,$label,$mod,++$i]);
$users=[['admin',array_keys(permissions_catalog())],['viewer',['PENGAJUAN_QUEUE_VIEW','PENGAJUAN_FILTER_PJ_APPROVED','PENGAJUAN_DETAIL_VIEW','LAMPIRAN_SURVEI_VIEW']],['finance',['PENGAJUAN_FILTER_PJ_APPROVED','PENGAJUAN_DETAIL_VIEW','LAMPIRAN_SURVEI_VIEW','VALIDASI_KEUANGAN_VIEW','VALIDASI_KEUANGAN_ACTION']],['empty',[]],['execution',['PENGAJUAN_DETAIL_VIEW','TINDAK_LANJUT_UPDATE','TINDAK_LANJUT_CLOSE','LAMPIRAN_BAST_VIEW','LAMPIRAN_BAST_UPLOAD']]];
foreach($users as [$name,$permissions]){sql($web,'INSERT INTO web_users(nik,nama_tampilan,username,password_hash,is_active,must_change_password,created_at,updated_at) VALUES(?,?,?,?,1,0,?,?)',[$name==='admin'?'QA001':($name==='execution'?'QA004':null),'Penguji '.ucfirst($name),$name,password_hash('Sipensa-Test-2026!',PASSWORD_DEFAULT),now(),now()]);$uid=(int)$web->lastInsertId();foreach($permissions as $p)sql($web,'INSERT INTO user_permissions(id_user,kode_permission,granted_at) VALUES(?,?,?)',[$uid,$p,now()]);}
if(!is_dir(__DIR__.'/artifacts'))mkdir(__DIR__.'/artifacts',0700,true);
$im=imagecreatetruecolor(320,240);$color=imagecolorallocate($im,135,194,242);imagefill($im,0,0,$color);imagepng($im,__DIR__.'/artifacts/upload.png');imagedestroy($im);
sql($simrs,'INSERT INTO setting VALUES(?,?,?,?,?,?,?)',['RS PENGUJIAN SIPENSA','Jl. Pengujian No. 32','Kota Uji','Provinsi Uji','021-123456','uji@example.test',file_get_contents(__DIR__.'/artifacts/upload.png')]);
echo "TEST_FIXTURES_READY\n";
