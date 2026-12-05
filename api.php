<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';require __DIR__.'/app/auth.php';require __DIR__.'/app/export.php';
start_session();header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function json_response(mixed $data,int $code=200): never {http_response_code($code);echo json_encode(['success'=>true,'data'=>$data],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;}
try{
    $path=trim((string)($_SERVER['PATH_INFO']??$_GET['route']??''),'/');$path=preg_replace('#^(api/)?v1/#','',$path);$method=$_SERVER['REQUEST_METHOD'];
    if(str_contains($_SERVER['CONTENT_TYPE']??'','application/json')){$_POST=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);if(!is_array($_POST))fail('Payload JSON tidak valid.');}
    if($method==='GET'&&$path==='auth/csrf')json_response(['csrf'=>$_SESSION['csrf']]);
    if($method!=='GET')check_csrf();
    if($path==='auth/login'&&$method==='POST'){login_user((string)($_POST['username']??''),(string)($_POST['password']??''));json_response(['authenticated'=>true,'csrf'=>$_SESSION['csrf']]);}
    if(!user())fail('Silakan masuk.',401);
    if($path==='auth/me'&&$method==='GET')json_response(user());
    if($path==='auth/logout'&&$method==='POST'){$_SESSION=[];session_destroy();json_response(['authenticated'=>false]);}
    if($path==='auth/password'&&$method==='POST'){change_password($_POST);json_response(['updated'=>true]);}
    if(user()['must_change_password'])fail('Ganti password awal melalui halaman Akun terlebih dahulu.',403);
    if($path==='pengajuan'&&$method==='GET'){
        if(!can('PENGAJUAN_QUEUE_VIEW')&&!can('PENGAJUAN_FILTER_PJ_APPROVED'))fail('Akses antrean ditolak.',403);$r=pengajuan_list(filters($_GET));$r['rows']=redacted_rows($r['rows']);json_response($r);
    }
    if($path==='monitoring/summary'&&$method==='GET'){require_permission('MONITORING_SUMMARY_VIEW');$r=pengajuan_list(filters($_GET,true),true);$summary=['total'=>$r['total'],'pj'=>[],'keuangan'=>[],'pelaksanaan'=>[]];foreach($r['rows'] as $row){foreach(['pj'=>$row['tindak_lanjut']['status_proses'],'keuangan'=>$row['validasi_keuangan']['status_validasi']??'Belum Validasi','pelaksanaan'=>$row['tindak_lanjut']['status_tindak_lanjut']] as $key=>$value)$summary[$key][$value]=($summary[$key][$value]??0)+1;}json_response($summary);}
    if($path==='laporan/rekapitulasi'&&$method==='GET'){require_permission('LAPORAN_REKAP_VIEW');$f=filters($_GET,true);$r=pengajuan_list($f,true);if(isset($_GET['export']))export_report((string)$_GET['export'],$r['rows'],$f);json_response(['rows'=>$r['rows'],'totals'=>report_totals($r['rows'])]);}
    if($path==='users'&&$method==='GET'){require_permission('USER_MANAGEMENT_MANAGE');json_response(sql(db(),'SELECT id_user,nik,nama_tampilan,username,keterangan_jabatan,is_active FROM web_users ORDER BY nama_tampilan')->fetchAll());}
    if($path==='users'&&$method==='POST'){save_user($_POST);json_response(['saved'=>true]);}
    if($path==='laporan/pemohon'&&$method==='GET'){require_permission('LAPORAN_REKAP_VIEW');json_response(report_requesters((string)($_GET['q']??'')));}
    if($path==='pegawai'&&$method==='GET'){require_permission('USER_MANAGEMENT_MANAGE');$q=trim((string)($_GET['q']??''));if(mb_strlen($q)<2)json_response([]);$q='%'.mb_substr(strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']),0,60).'%';json_response(sql(db('SIMRS'),"SELECT nik,nama,jbtn,departemen FROM pegawai WHERE (nik LIKE ? ESCAPE '!' OR nama LIKE ? ESCAPE '!') AND stts_aktif='AKTIF' ORDER BY nama LIMIT 20",[$q,$q])->fetchAll());}
    if($method==='GET'&&preg_match('#^pengajuan/([^/]+)/cetak$#',$path,$m)){$r=record_detail(rawurldecode($m[1]));require ROOT.'/app/document.php';export_pengajuan($r);}
    if(preg_match('#^pengajuan/([^/]+)(?:/(verifikasi-pj|validasi-keuangan|tindak-lanjut|lampiran)(?:/(\d+))?)?$#',$path,$m)){
        $id=rawurldecode($m[1]);$operation=$m[2]??'';if($method==='GET'&&$operation==='')json_response(record_detail($id));
        $action=match($operation){'verifikasi-pj'=>'pj','validasi-keuangan'=>'finance','tindak-lanjut'=>'progress','lampiran'=>$method==='DELETE'?'delete_attachment':'upload',default=>''};
        $expected=match($operation){'verifikasi-pj','tindak-lanjut'=>'PATCH','validasi-keuangan'=>'POST','lampiran'=>$method==='DELETE'?'DELETE':'POST',default=>''};
        if($action&&$method===$expected){if(isset($m[3]))$_POST['id_lampiran']=$m[3];mutate($id,$action,$_POST);json_response(['saved'=>true]);}
    }
    fail('Endpoint tidak ditemukan.',404);
}catch(Throwable $e){$code=$e instanceof AppError?$e->getCode():($e instanceof JsonException?400:503);if(!$e instanceof AppError)error_log((string)$e);http_response_code($code?:422);echo json_encode(['success'=>false,'message'=>$e instanceof AppError?$e->getMessage():($e instanceof JsonException?'JSON tidak valid.':'Layanan data tidak tersedia.')],JSON_UNESCAPED_UNICODE);}
