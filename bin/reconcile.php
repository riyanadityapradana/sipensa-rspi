<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
// Read-only inspection by default. --apply repairs WEB data only after checking SIMRS.
$apply=in_array('--apply',$argv,true);$jobs=sql(db(),"SELECT * FROM sync_jobs WHERE status IN ('pending','review') ORDER BY id_job")->fetchAll();
foreach($jobs as $j){$r=source_record($j['no_pengajuan']);$s=sql(db(),'SELECT * FROM tindak_lanjut_pengajuan WHERE no_pengajuan=?',[$j['no_pengajuan']])->fetch();
    $status=$r['status']===$j['target_simrs']?'recoverable':($r['status']===$j['source_status']?'failed':'review');
    echo 'Job '.$j['id_job'].': '.$status."\n";if(!$apply)continue;$d=db();try{$d->beginTransaction();$locked=sql($d,'SELECT * FROM sync_jobs WHERE id_job=? FOR UPDATE',[$j['id_job']])->fetch();if(!in_array($locked['status'],['pending','review'],true)){$d->rollBack();continue;}
        sql($d,'INSERT IGNORE INTO tindak_lanjut_pengajuan(no_pengajuan,status_proses,updated_at) VALUES(?,?,?)',[$j['no_pengajuan'],default_extension($r)['status_proses'],now()]);$s=sql($d,'SELECT * FROM tindak_lanjut_pengajuan WHERE no_pengajuan=? FOR UPDATE',[$j['no_pengajuan']])->fetch();
        $r=source_record($j['no_pengajuan']);$status=$r['status']===$j['target_simrs']?'recoverable':($r['status']===$j['source_status']?'failed':'review');
        if($status==='recoverable'&&(int)$s['version']===(int)$j['expected_version']&&!sql($d,'SELECT no_pengajuan FROM validasi_pengajuan_inventaris WHERE no_pengajuan=?',[$j['no_pengajuan']])->fetchColumn()){
            sql($d,'UPDATE tindak_lanjut_pengajuan SET status_proses=?,nik_pj_verifikator=?,catatan_pj=?,tgl_verifikasi_pj=?,version=version+1,updated_at=? WHERE no_pengajuan=?',[$j['target_pj'],$j['nik_aktor'],$j['catatan'],$j['created_at'],now(),$j['no_pengajuan']]);
            sql($d,'INSERT INTO log_status_pengajuan(no_pengajuan,nik_aktor,id_user_aktor,aksi_permission,status_proses,status_tindak_lanjut,catatan_log,created_at) VALUES(?,?,?,?,?,?,?,?)',[$j['no_pengajuan'],$j['nik_aktor'],$j['id_user_aktor'],'VERIFIKASI_PJ_ACTION',$j['target_pj'],$s['status_tindak_lanjut'],'Rekonsiliasi job '.$j['id_job'].': '.$j['catatan'],now()]);$status='applied';
        }elseif($status==='recoverable')$status='review';
        sql($d,'UPDATE sync_jobs SET status=?,updated_at=? WHERE id_job=?',[$status,now(),$j['id_job']]);$d->commit();
    }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
echo count($jobs)." journal entries checked. SIMRS was read only.\n";
