<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
// Inspection is read-only. --apply finalizes WEB finance data, never SIMRS data.
try{
    $apply=in_array('--apply',$argv,true);$jobs=sql(db(),"SELECT * FROM sync_jobs WHERE status IN ('pending','review') ORDER BY id_job")->fetchAll();
    foreach($jobs as $job){$result=reconcile_sync_job($job,$apply);echo 'Job '.$job['id_job'].': '.$result.PHP_EOL;}
    echo count($jobs)." journal entries checked. SIMRS was read only.\n";
}catch(Throwable $e){fwrite(STDERR,'RECONCILE_FAILED: '.($e instanceof AppError?$e->getMessage():'Pemeriksaan/pemulihan gagal (kode '.$e->getCode().').').PHP_EOL);exit(1);}
