<?php
declare(strict_types=1);
function execution_legacy_types(): array {return ['On Proses Pembelian'=>EXECUTION_TYPES[0],'On Proses Pengerjaan'=>EXECUTION_TYPES[1],INTERNAL_EXECUTION_STATUS=>INTERNAL_EXECUTION_STATUS];}
function execution_final_enum(): string {return "enum('Belum Ditindaklanjuti','Sedang Diproses','Selesai')";}
function execution_today(): string {static $today;return $today??=sql(db(),'SELECT CURRENT_DATE()')->fetchColumn();}
function execution_tracking_columns(): array {return sql(db(),"SELECT COLUMN_NAME,COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tindak_lanjut_pengajuan'")->fetchAll(PDO::FETCH_KEY_PAIR);}
function execution_tracking_ready(): bool {
    $columns=execution_tracking_columns();return isset($columns['jenis_pelaksanaan'],$columns['estimasi_selesai'],$columns['tgl_selesai'])&&($columns['status_tindak_lanjut']??'')===execution_final_enum();
}
function execution_overdue(array $r,?string $today=null): bool {
    $s=$r['tindak_lanjut'];return $s['status_tindak_lanjut']==='Sedang Diproses'&&!empty($s['estimasi_selesai'])&&$s['estimasi_selesai']<($today??execution_today());
}
function execution_date(?string $value): string {return $value?date('d/m/Y',strtotime($value)):'—';}
function migrate_execution_tracking(bool $apply): array {
    $name=env('WEB_DB_NAME');if(!in_array(env('WEB_DB_HOST'),['127.0.0.1','localhost','::1'],true)||!preg_match('/^sipensa_[a-z0-9_]+$/',$name))throw new RuntimeException('Target migrasi harus database SIPENSA lokal.');
    $d=db();$columns=execution_tracking_columns();$status=$columns['status_tindak_lanjut']??'';
    $legacy="enum('Belum Ditindaklanjuti','On Proses Pembelian','On Proses Pengerjaan','Selesai')";$extended=substr($legacy,0,-1).",'".INTERNAL_EXECUTION_STATUS."')";$transition=substr($extended,0,-1).",'Sedang Diproses')";
    if(!in_array($status,[$legacy,$extended,$transition,execution_final_enum()],true))throw new RuntimeException('ENUM pelaksanaan tidak dikenal; migrasi dihentikan.');
    $definitions=['jenis_pelaksanaan'=>"enum('Pembelian / Pengadaan','Pengerjaan / Jasa','Perbaikan / Penggantian Unit RS')",'estimasi_selesai'=>'date','tgl_selesai'=>'datetime'];$alter=[];
    foreach($definitions as $column=>$definition){if(!isset($columns[$column]))$alter[]='ADD COLUMN `'.$column.'` '.$definition.' NULL DEFAULT NULL';elseif($columns[$column]!==$definition)throw new RuntimeException('Tipe kolom '.$column.' tidak sesuai.');}
    $indexes=sql($d,"SELECT INDEX_NAME,COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tindak_lanjut_pengajuan'")->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach(['jenis_pelaksanaan','estimasi_selesai'] as $column){$key='idx_'.$column;if(!isset($indexes[$key]))$alter[]='ADD KEY `'.$key.'` (`'.$column.'`)';elseif($indexes[$key]!==$column)throw new RuntimeException('Indeks '.$key.' tidak sesuai.');}
    $counts=sql($d,'SELECT status_tindak_lanjut,COUNT(*) AS total FROM tindak_lanjut_pengajuan GROUP BY status_tindak_lanjut')->fetchAll();
    if(!$apply)return ['database'=>$name,'mode'=>'check','schema_ready'=>execution_tracking_ready(),'schema_changes'=>$alter,'simplify_enum'=>$status!==execution_final_enum(),'status_counts'=>$counts,'rows_updated'=>0];
    $d->exec('SET SESSION lock_wait_timeout=5');$base=migrate_nonbudget_execution(true);
    if($alter)$d->exec('ALTER TABLE tindak_lanjut_pengajuan '.implode(', ',$alter));
    $status=execution_tracking_columns()['status_tindak_lanjut'];if($status!==execution_final_enum()&&$status!==$transition)$d->exec('ALTER TABLE tindak_lanjut_pengajuan MODIFY status_tindak_lanjut '.$transition." NOT NULL DEFAULT 'Belum Ditindaklanjuti'");
    $updated=0;$unknown=0;
    try{
        $d->beginTransaction();$rows=sql($d,'SELECT * FROM tindak_lanjut_pengajuan ORDER BY no_pengajuan FOR UPDATE')->fetchAll();
        foreach($rows as $s){
            $state=$s['status_tindak_lanjut'];$type=$s['jenis_pelaksanaan'];$completed=$s['tgl_selesai'];
            if(isset(execution_legacy_types()[$state])){
                $mapped=execution_legacy_types()[$state];if($type!==null&&$type!==$mapped)throw new RuntimeException('Metode dan status lama bertentangan; periksa data sebelum migrasi.');$type=$mapped;$state='Sedang Diproses';
            }elseif(!in_array($state,EXECUTION_STATES,true))throw new RuntimeException('Status baris tidak dikenal; migrasi data dibatalkan.');
            if($state==='Selesai'&&($type===null||$completed===null)){
                $close=sql($d,"SELECT id_log,created_at FROM log_status_pengajuan WHERE no_pengajuan=? AND aksi_permission='TINDAK_LANJUT_CLOSE' AND status_tindak_lanjut='Selesai' ORDER BY id_log DESC LIMIT 1",[$s['no_pengajuan']])->fetch();
                if($completed===null&&$close)$completed=$close['created_at'];
                if($type===null&&$close){$args=[$s['no_pengajuan'],$close['id_log']];$prior=sql($d,"SELECT status_tindak_lanjut FROM log_status_pengajuan WHERE no_pengajuan=? AND id_log<? AND status_tindak_lanjut IN ('On Proses Pembelian','On Proses Pengerjaan','Perbaikan / Penggantian Unit RS') ORDER BY id_log DESC LIMIT 1",$args)->fetchColumn();if($prior)$type=execution_legacy_types()[$prior];}
                if($type===null)$unknown++;
            }
            if($state!==$s['status_tindak_lanjut']||$type!==$s['jenis_pelaksanaan']||$completed!==$s['tgl_selesai']){
                sql($d,'UPDATE tindak_lanjut_pengajuan SET status_tindak_lanjut=?,jenis_pelaksanaan=?,tgl_selesai=?,version=version+1 WHERE no_pengajuan=?',[$state,$type,$completed,$s['no_pengajuan']]);$updated++;
            }
        }$d->commit();
    }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
    if(execution_tracking_columns()['status_tindak_lanjut']!==execution_final_enum())$d->exec('ALTER TABLE tindak_lanjut_pengajuan MODIFY status_tindak_lanjut '.execution_final_enum()." NOT NULL DEFAULT 'Belum Ditindaklanjuti'");
    return ['database'=>$name,'mode'=>'apply','schema_ready'=>execution_tracking_ready(),'rows_updated'=>$updated,'completed_method_unknown'=>$unknown,'schema_changed'=>(bool)$alter||$status!==execution_final_enum()||$base['schema_changed'],'simrs_writes'=>0];
}
