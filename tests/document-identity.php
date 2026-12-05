<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
putenv('WEB_DB_HOST=127.0.0.1');putenv('WEB_DB_NAME=sipensa_test_web');putenv('WEB_DB_USER=root');putenv('WEB_DB_PASS=');
putenv('SIMRS_DB_HOST=127.0.0.1');putenv('SIMRS_DB_NAME=sipensa_test_simrs');putenv('SIMRS_DB_USER=root');putenv('SIMRS_DB_PASS=');
putenv('STORAGE_PATH='.__DIR__.'/artifacts/storage');
require __DIR__.'/../app/bootstrap.php';require ROOT.'/app/export.php';require ROOT.'/app/document.php';
$admin=sql(db(),"SELECT id_user,session_version FROM web_users WHERE username='admin'")->fetch();
$_SESSION=['uid'=>$admin['id_user'],'sv'=>$admin['session_version']];$r=record_detail('QA-001');
$r['nik']=null;$signers=letter_signers($r);
if($signers[0]['qr']!==null)throw new RuntimeException('Missing applicant identity must not create a QR.');
$r['nama_pj']='Pejabat Ditunjuk';$r['tindak_lanjut']['nik_pj_verifikator']='MISSING-QA';$signers=letter_signers($r);
if($signers[1]['person']['nama']==='Pejabat Ditunjuk'||$signers[1]['person']['nik']!=='MISSING-QA')throw new RuntimeException('Missing verifier must not be replaced by an unrelated appointed PJ identity.');
echo "DOCUMENT_IDENTITY_OK: 2 checks; missing identities do not create or misattribute approval.\n";
