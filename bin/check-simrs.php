<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
try {
$source=db('SIMRS');$database=$source->query('SELECT DATABASE()')->fetchColumn();
$table=sql($source,'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=?',[$database,'pengajuan_inventaris'])->fetchColumn();
$status=sql($source,"SHOW COLUMNS FROM pengajuan_inventaris LIKE 'status'")->fetch();
$grants=$source->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_COLUMN);$allowed=false;
foreach($grants as $grant){if(!preg_match('/^GRANT (.+) ON (.+) TO /i',$grant,$m))continue;$scope=str_replace('`','',$m[2]);if(!in_array($scope,['*.*',$database.'.*',$database.'.pengajuan_inventaris'],true))continue;
    if(str_contains($m[1],'ALL PRIVILEGES'))$allowed=true;
    elseif(preg_match('/\bUPDATE\b(?:\s*\(([^)]*)\))?/i',$m[1],$update)&&(!isset($update[1])||preg_match('/(?:^|,)\s*`?status`?\s*(?:,|$)/i',$update[1])))$allowed=true;
}
echo json_encode(['application_database_host'=>env('WEB_DB_HOST'),'application_database'=>env('WEB_DB_NAME'),'simrs_host'=>env('SIMRS_DB_HOST'),'simrs_database'=>$database,'sync_enabled'=>env('SIMRS_SYNC_ENABLED')==='1','source_engine'=>$table,'status_column'=>$status['Type']??null,'can_update_status'=>$allowed,'source_requests'=>(int)$source->query('SELECT COUNT(*) FROM pengajuan_inventaris')->fetchColumn(),'source_writes_performed'=>false],JSON_PRETTY_PRINT)."\n";
if(!$allowed||strtoupper((string)$table)!=='INNODB')exit(1);
} catch (Throwable $e) {
    fwrite(STDERR, 'SIMRS_CHECK_FAILED: pemeriksaan koneksi/schema gagal (kode '.(string)$e->getCode()."). Kredensial tidak ditampilkan.\n");
    exit(1);
}
