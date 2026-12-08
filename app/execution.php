<?php
declare(strict_types=1);

// Additive WEB-only migration for SPSDP-36. No source/SIMRS connection is used.
function execution_migration_changes(): array {
    $rows=sql(db(),"SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND ((TABLE_NAME='tindak_lanjut_pengajuan' AND COLUMN_NAME IN ('status_tindak_lanjut','catatan_pj','nilai_realisasi','no_referensi_pengadaan')) OR (TABLE_NAME='log_status_pengajuan' AND COLUMN_NAME='status_tindak_lanjut'))")->fetchAll();
    $columns=[];foreach($rows as $r)$columns[$r['TABLE_NAME']][$r['COLUMN_NAME']]=$r;
    if(count($rows)!==5)throw new RuntimeException('Kolom pelaksanaan/audit belum lengkap.');
    $changes=[];$table='tindak_lanjut_pengajuan';$status=$columns[$table]['status_tindak_lanjut'];
    $old="enum('Belum Ditindaklanjuti','On Proses Pembelian','On Proses Pengerjaan','Selesai')";
    $next=substr($old,0,-1).",'".INTERNAL_EXECUTION_STATUS."')";
    $tracking="enum('Belum Ditindaklanjuti','Sedang Diproses','Selesai')";
    $transition=substr($next,0,-1).",'Sedang Diproses')";
    if(!in_array($status['COLUMN_TYPE'],[$old,$next,$tracking,$transition],true))throw new RuntimeException('ENUM pelaksanaan tidak dikenal; periksa schema sebelum migrasi.');
    if($status['COLUMN_TYPE']===$old)$changes[$table][]='MODIFY COLUMN status_tindak_lanjut '.$next." NOT NULL DEFAULT 'Belum Ditindaklanjuti'";
    foreach(['catatan_pj'=>'varchar(255)','nilai_realisasi'=>'decimal(15,2)','no_referensi_pengadaan'=>'varchar(100)'] as $name=>$type){
        $column=$columns[$table][$name];if(strtolower($column['COLUMN_TYPE'])!==$type)throw new RuntimeException('Tipe kolom '.$name.' tidak sesuai schema SIPENSA.');
        if($column['IS_NULLABLE']!=='YES')$changes[$table][]='MODIFY COLUMN `'.$name.'` '.$type.' NULL DEFAULT NULL';
    }
    $audit=$columns['log_status_pengajuan']['status_tindak_lanjut'];
    if(!preg_match('/^varchar\(\d+\)$/i',$audit['COLUMN_TYPE'])||$audit['IS_NULLABLE']!=='YES')throw new RuntimeException('Tipe kolom status audit tidak sesuai schema SIPENSA.');
    if((int)$audit['CHARACTER_MAXIMUM_LENGTH']<max(50,strlen(INTERNAL_EXECUTION_STATUS)))$changes['log_status_pengajuan'][]='MODIFY COLUMN status_tindak_lanjut VARCHAR(50) NULL DEFAULT NULL';
    return $changes;
}
function migrate_nonbudget_execution(bool $apply): array {
    $name=env('WEB_DB_NAME');
    if(!in_array(env('WEB_DB_HOST'),['127.0.0.1','localhost','::1'],true)||!preg_match('/^sipensa_[a-z0-9_]+$/',$name))throw new RuntimeException('Target migrasi harus database SIPENSA lokal.');
    $before=execution_migration_changes();
    if($apply&&$before){$d=db();$d->exec('SET SESSION lock_wait_timeout=5');foreach($before as $table=>$changes)$d->exec('ALTER TABLE `'.$table.'` '.implode(', ',$changes));}
    return ['database'=>$name,'mode'=>$apply?'apply':'check','changes_before'=>$before,'changes_after'=>execution_migration_changes(),'schema_changed'=>$apply&&(bool)$before,'existing_decisions_updated'=>0];
}
