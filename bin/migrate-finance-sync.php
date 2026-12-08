<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
try{echo json_encode(migrate_finance_sync(in_array('--apply',$argv,true)),JSON_PRETTY_PRINT).PHP_EOL;}
catch(Throwable $e){fwrite(STDERR,'FINANCE_SYNC_MIGRATION_FAILED: '.($e instanceof PDOException?'Pemeriksaan/perubahan metadata gagal (kode '.$e->getCode().').':$e->getMessage()).PHP_EOL);exit(1);}
