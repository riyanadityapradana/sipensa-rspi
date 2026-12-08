<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';start_session();
try{
    require_permission('PENGAJUAN_DETAIL_VIEW');$a=sql(db(),'SELECT * FROM lampiran_pengajuan_inventaris WHERE id_lampiran=?',[(int)($_GET['id']??0)])->fetch();if(!$a)fail('Lampiran tidak ditemukan.',404);
    require_permission($a['jenis_lampiran']==='SURVEI_TEKNIS'?'LAMPIRAN_SURVEI_VIEW':'LAMPIRAN_BAST_VIEW');$r=aggregate([source_record($a['no_pengajuan'])])[0];ensure_record_scope($r);
    if($a['jenis_lampiran']==='BUKTI_SERAH_TERIMA'&&!execution_ready($r))fail('Bukti serah terima hanya tersedia setelah persetujuan PJ dan keputusan validasi Keuangan.',403);
    $path=realpath(storage_root().'/'.$a['path_file']);$base=realpath(storage_root().'/uploads');if(!$path||!$base||!str_starts_with($path,$base.DIRECTORY_SEPARATOR)||!is_file($path))fail('Berkas tidak tersedia.',404);
    header('Content-Type: image/jpeg');header('X-Content-Type-Options: nosniff');header('Content-Security-Policy: default-src \'none\'');header('Cache-Control: private, no-store');header('Content-Length: '.filesize($path));session_write_close();readfile($path);
}catch(Throwable $e){if(!$e instanceof AppError)error_log('[SPSDP-25] image '.(int)($_GET['id']??0).': '.get_class($e).' '.$e->getMessage());http_response_code($e instanceof AppError?$e->getCode():503);header('Content-Type: text/plain; charset=UTF-8');echo $e instanceof AppError?$e->getMessage():'Berkas tidak dapat ditampilkan.';}
