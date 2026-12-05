<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../app/bootstrap.php';
if(env('WEB_DB_HOST')!=='127.0.0.1'||env('WEB_DB_NAME')!=='sipensa_rspi'||env('SIMRS_SYNC_ENABLED')!=='0')exit('Refused: expected local install with SIMRS sync disabled.');
$name='qa_smoke_'.substr(hash('sha256',ROOT),0,10);
if(($argv[1]??'')==='cleanup'){sql(db(),'DELETE FROM web_users WHERE username=?',[$name]);echo "LIVE_SMOKE_ACCOUNT_REMOVED\n";exit;}
$pass=bin2hex(random_bytes(15));sql(db(),'INSERT INTO web_users(nama_tampilan,username,password_hash,must_change_password,created_at,updated_at) VALUES(?,?,?,0,?,?)',['Penguji Sementara',$name,password_hash($pass,PASSWORD_DEFAULT),now(),now()]);$id=(int)db()->lastInsertId();foreach(array_keys(permissions_catalog()) as $p)sql(db(),'INSERT INTO user_permissions(id_user,kode_permission,granted_at) VALUES(?,?,?)',[$id,$p,now()]);
echo json_encode(['username'=>$name,'password'=>$pass]);
