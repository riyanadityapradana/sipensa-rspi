<?php
declare(strict_types=1);

function finance_sync_columns(): array {return [
    'sync_stage'=>"ENUM('pj','finance') NOT NULL DEFAULT 'pj'",
    'target_finance'=>"ENUM('Disetujui Keuangan','Disetujui Sebagian','Ditolak Keuangan') NULL",
    'jumlah_disetujui'=>'DECIMAL(15,2) NULL','anggaran_disetujui'=>'DECIMAL(15,2) NULL'
];}
function finance_sync_missing_columns(): array {
    $columns=sql(db(),'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',['sync_jobs'])->fetchAll(PDO::FETCH_COLUMN);
    if(!$columns)throw new RuntimeException('Tabel sync_jobs belum tersedia.');
    return array_diff_key(finance_sync_columns(),array_flip($columns));
}
function migrate_finance_sync(bool $apply): array {
    $name=env('WEB_DB_NAME');
    if(!in_array(env('WEB_DB_HOST'),['127.0.0.1','localhost','::1'],true)||!preg_match('/^sipensa_[a-z0-9_]+$/',$name))throw new RuntimeException('Target migrasi harus database SIPENSA lokal.');
    $missing=finance_sync_missing_columns();
    if($apply&&$missing){$parts=[];foreach($missing as $column=>$definition)$parts[]='ADD COLUMN `'.$column.'` '.$definition;db()->exec('SET SESSION lock_wait_timeout=5');db()->exec('ALTER TABLE sync_jobs '.implode(', ',$parts));}
    return ['database'=>$name,'mode'=>$apply?'apply':'check','missing_before'=>array_keys($missing),'missing_after'=>array_keys(finance_sync_missing_columns()),'schema_changed'=>$apply&&(bool)$missing,'existing_decisions_updated'=>0];
}
function finance_decision(array $input,array $source): array {
    $status=(string)($input['status_validasi']??'');if(!in_array($status,['Disetujui Keuangan','Disetujui Sebagian','Ditolak Keuangan'],true))fail('Keputusan Keuangan tidak valid.');
    $qty=decimal_input($input,'jumlah_disetujui');$budget=decimal_input($input,'anggaran_disetujui');$note=text_input($input,'catatan',200,true);
    if((float)$qty>(float)$source['jumlah'])fail('Jumlah disetujui melebihi jumlah pengajuan.');
    if($status==='Ditolak Keuangan'&&((float)$qty!==0.0||(float)$budget!==0.0))fail('Penolakan harus memakai jumlah dan anggaran nol.');
    if($status!=='Ditolak Keuangan'&&((float)$qty<=0||(float)$budget<=0))fail('Persetujuan memerlukan jumlah dan anggaran lebih dari nol.');
    if($status==='Disetujui Keuangan'&&(float)$qty!==(float)$source['jumlah'])fail('Persetujuan penuh harus sesuai jumlah pengajuan.');
    return ['status_validasi'=>$status,'jumlah_disetujui'=>$qty,'anggaran_disetujui'=>$budget,'catatan'=>$note];
}
function save_finance_decision(string $id,string $nik,string $at,array $decision): void {
    sql(db(),'INSERT INTO validasi_pengajuan_inventaris(no_pengajuan,nik_validator,validated_at,status_validasi,jumlah_disetujui,anggaran_disetujui,catatan) VALUES(?,?,?,?,?,?,?)',[$id,$nik,$at,$decision['status_validasi'],$decision['jumlah_disetujui'],$decision['anggaran_disetujui'],$decision['catatan']]);
}
function finance_sync_target(string $status): string {return $status==='Ditolak Keuangan'?'Ditolak':'Disetujui';}
function sync_is_conflict(Throwable $error): bool {return $error instanceof PDOException&&($error->getCode()==='40001'||in_array((int)($error->errorInfo[1]??0),[1205,1213],true));}
function sync_decimal(string $value): string {
    [$whole,$fraction]=array_pad(explode('.',$value,2),2,'');return (ltrim($whole,'0')?:'0').'.'.str_pad($fraction,2,'0');
}
function finance_sync_job_decision(array $job,array $source): array {
    return finance_decision(['status_validasi'=>$job['target_finance']??'','jumlah_disetujui'=>$job['jumlah_disetujui']??'','anggaran_disetujui'=>$job['anggaran_disetujui']??'','catatan'=>$job['catatan']],$source);
}
function finance_sync_recovery_state(array $job,array $source,array|false $state,array|false $finance): string {
    if(($job['sync_stage']??'pj')!=='finance')return 'legacy_pj_review';
    try{$decision=finance_sync_job_decision($job,$source);}catch(AppError $e){return 'review';}
    if(!$state||$job['target_pj']!=='Disetujui PJ'||$job['target_simrs']!==finance_sync_target($decision['status_validasi'])||!$job['nik_aktor']||!$job['created_at'])return 'review';
    if($state['status_proses']!=='Disetujui PJ')return 'review';
    if($finance){
        $same=$finance['status_validasi']===$decision['status_validasi']&&$finance['nik_validator']===$job['nik_aktor']&&$finance['validated_at']===$job['created_at']&&$finance['catatan']===$decision['catatan']
            &&sync_decimal($finance['jumlah_disetujui'])===sync_decimal($decision['jumlah_disetujui'])&&sync_decimal($finance['anggaran_disetujui'])===sync_decimal($decision['anggaran_disetujui']);
        return $same&&$source['status']===$job['target_simrs']&&(int)$state['version']===(int)$job['expected_version']+1?'already_applied':'review';
    }
    if((int)$state['version']!==(int)$job['expected_version']||$state['status_tindak_lanjut']!=='Belum Ditindaklanjuti')return 'review';
    return $source['status']===$job['target_simrs']?'recoverable':($source['status']===$job['source_status']?'failed':'review');
}
function reconcile_sync_job(array $job,bool $apply): string {
    $d=db();$id=$job['no_pengajuan'];
    try{
        if($apply){
            $d->beginTransaction();$state=sql($d,'SELECT * FROM tindak_lanjut_pengajuan WHERE no_pengajuan=? FOR UPDATE',[$id])->fetch();
            $job=sql($d,'SELECT * FROM sync_jobs WHERE id_job=? FOR UPDATE',[$job['id_job']])->fetch();
            if(!$job||!in_array($job['status'],['pending','review'],true)){$d->rollBack();return 'unchanged';}
        }else $state=sql($d,'SELECT * FROM tindak_lanjut_pengajuan WHERE no_pengajuan=?',[$id])->fetch();
        $source=source_record($id);$finance=sql($d,'SELECT * FROM validasi_pengajuan_inventaris WHERE no_pengajuan=?',[$id])->fetch();
        $result=finance_sync_recovery_state($job,$source,$state,$finance);
        if(!$apply)return $result;
        if($result==='recoverable'&&sql($d,"SELECT id_job FROM sync_jobs WHERE no_pengajuan=? AND id_job<>? AND status IN ('pending','review') LIMIT 1",[$id,$job['id_job']])->fetchColumn())$result='review';
        if($result==='recoverable'){
            $decision=finance_sync_job_decision($job,$source);save_finance_decision($id,$job['nik_aktor'],$job['created_at'],$decision);bump($id);
            sql($d,'INSERT INTO log_status_pengajuan(no_pengajuan,nik_aktor,id_user_aktor,aksi_permission,status_proses,status_validasi,status_tindak_lanjut,catatan_log,created_at) VALUES(?,?,?,?,?,?,?,?,?)',[$id,$job['nik_aktor'],$job['id_user_aktor'],'VALIDASI_KEUANGAN_ACTION',$state['status_proses'],$decision['status_validasi'],$state['status_tindak_lanjut'],'Rekonsiliasi job '.$job['id_job'].': '.$decision['catatan'],now()]);
        }
        $status=match($result){'recoverable','already_applied'=>'applied','failed'=>'failed',default=>'review'};
        $message=$result==='legacy_pj_review'?'Jurnal verifikasi PJ lama. Periksa manual; tidak difinalisasi otomatis oleh aturan Keuangan.':($status==='review'?'Keadaan SIMRS atau data lokal tidak sesuai jurnal. Perlu pemeriksaan manual.':null);
        sql($d,'UPDATE sync_jobs SET status=?,error_message=?,updated_at=? WHERE id_job=?',[$status,$message,now(),$job['id_job']]);$d->commit();return $result;
    }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
