<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
if(!in_array('--apply',$argv,true)){echo "Usage: php bin/install.php --apply\nCreates an empty LOCAL database only. Never drops or alters an existing installation.\n";exit;}
if(!in_array(env('WEB_DB_HOST'),['127.0.0.1','localhost','::1'],true))exit("Refused: installer is restricted to a local database. For server deployment import database/schema.sql manually.\n");
$name=env('WEB_DB_NAME','sipensa_rspi');if(!preg_match('/^sipensa_[a-z0-9_]+$/',$name))exit("Refused: database must begin with sipensa_.\n");
$p=db('WEB',true);$exists=sql($p,'SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?',[$name])->fetchColumn();
if($exists&&$p->query('SHOW TABLES FROM `'.$name.'`')->fetchColumn())exit("Refused: database is not empty. No schema changes applied.\n");
if(!$exists)$p->exec('CREATE DATABASE `'.$name.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$d=db();foreach(explode(';',file_get_contents(ROOT.'/database/schema.sql')) as $statement)if(trim($statement)!=='')$d->exec($statement);
$d->beginTransaction();$i=0;foreach(permissions_catalog() as $code=>[$module,$label])sql($d,'INSERT INTO master_permissions(kode_permission,nama_permission,modul,urutan) VALUES(?,?,?,?)',[$code,$label,$module,++$i]);
$password='Sp!'.bin2hex(random_bytes(9));sql($d,'INSERT INTO web_users(nama_tampilan,username,password_hash,keterangan_jabatan,created_at,updated_at) VALUES(?,?,?,?,?,?)',['Administrator Lokal','admin',password_hash($password,PASSWORD_DEFAULT),'Administrator SIPENSA',now(),now()]);$id=(int)$d->lastInsertId();
foreach(array_keys(permissions_catalog()) as $code)sql($d,'INSERT INTO user_permissions(id_user,kode_permission,granted_at) VALUES(?,?,?)',[$id,$code,now()]);$d->commit();
file_put_contents(ROOT.'/.local-credentials.txt',"SIPENSA-RSPI - akun awal lokal\nURL: http://localhost/sipensa-rspi/\nUsername: admin\nPassword: $password\nPassword dapat diganti melalui Pengaturan Akun. Hubungkan NIK melalui Manajemen User.\nJangan masukkan file ini ke GitHub.\n");
echo "LOCAL_INSTALL_OK: $name; 15 permissions. Initial credentials: .local-credentials.txt\n";
