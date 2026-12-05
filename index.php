<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';require __DIR__.'/app/auth.php';require __DIR__.'/app/export.php';require __DIR__.'/app/views.php';
header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: same-origin');header("Content-Security-Policy: default-src 'self'; img-src 'self' blob: data:; style-src 'self' 'unsafe-inline'; script-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");header('Cache-Control: no-store');
start_session();$view=(string)($_GET['view']??'monitoring');$message=null;$error=null;
try {
    if($_SERVER['REQUEST_METHOD']==='POST'){
        check_csrf();$action=(string)($_POST['action']??'');
        if($action==='login'){login_user((string)($_POST['username']??''),(string)($_POST['password']??''));go('index.php');}
        if(!user())go('index.php?view=login');
        if($action==='logout'){$_SESSION=[];session_destroy();go('index.php?view=login');}
        if($action==='change_password'){change_password($_POST);$_SESSION['flash']='Password berhasil diperbarui.';go('index.php');}
        if(user()['must_change_password'])go('index.php?view=account');
        if($action==='save_user'){save_user($_POST);$_SESSION['flash']='Akun dan hak akses berhasil disimpan.';go('index.php?view=users');}
        $id=(string)($_POST['no_pengajuan']??'');mutate($id,$action,$_POST);$_SESSION['flash']='Perubahan berhasil disimpan.';go('index.php?view=detail&id='.rawurlencode($id));
    }
    $u=user();if(!$u)$view='login';elseif($u['must_change_password'])$view='account';
    if($u&&$view==='login')go('index.php');
    if($view==='monitoring'&&$u&&!can('MONITORING_SUMMARY_VIEW')){
        $view=can('PENGAJUAN_QUEUE_VIEW')||can('PENGAJUAN_FILTER_PJ_APPROVED')?'pengajuan':(can('LAPORAN_REKAP_VIEW')?'laporan':(can('USER_MANAGEMENT_MANAGE')?'users':'welcome'));
    }
    $pageData=[];
    if(in_array($view,['monitoring','pengajuan','laporan'],true)){
        if($view==='monitoring')require_permission('MONITORING_SUMMARY_VIEW');elseif($view==='laporan')require_permission('LAPORAN_REKAP_VIEW');elseif(!can('PENGAJUAN_QUEUE_VIEW')&&!can('PENGAJUAN_FILTER_PJ_APPROVED'))fail('Anda tidak memiliki akses antrean.',403);
        $f=filters($_GET,$view!=='pengajuan');$pageData=pengajuan_list($f,$view!=='pengajuan');
        if($view==='laporan'&&isset($_GET['export']))export_report((string)$_GET['export'],$pageData['rows'],$f);
        if($view==='pengajuan')$pageData['rows']=redacted_rows($pageData['rows']);
    }elseif($view==='detail'){
        $pageData=record_detail((string)($_GET['id']??''));
        if(($_GET['export']??'')==='pdf'){require ROOT.'/app/document.php';export_pengajuan($pageData);}
    }
    elseif($view==='users'){
        require_permission('USER_MANAGEMENT_MANAGE');$pageData['users']=sql(db(),'SELECT id_user,nik,nama_tampilan,username,keterangan_jabatan,is_active FROM web_users ORDER BY nama_tampilan')->fetchAll();
        if(isset($_GET['edit'])){$pageData['edit']=sql(db(),'SELECT id_user,nik,nama_tampilan,username,keterangan_jabatan,is_active FROM web_users WHERE id_user=?',[(int)$_GET['edit']])->fetch();if(!$pageData['edit'])fail('Akun tidak ditemukan.',404);$pageData['edit']['permissions']=sql(db(),'SELECT kode_permission FROM user_permissions WHERE id_user=?',[(int)$_GET['edit']])->fetchAll(PDO::FETCH_COLUMN);}
    }elseif($view==='audit'){require_permission('USER_MANAGEMENT_MANAGE');$pageData['logs']=sql(db(),'SELECT l.*,u.nama_tampilan AS nama_aktor FROM log_status_pengajuan l LEFT JOIN web_users u ON u.id_user=l.id_user_aktor ORDER BY id_log DESC LIMIT 200')->fetchAll();$pageData['sync']=sql(db(),"SELECT id_job,no_pengajuan,target_pj,status,created_at FROM sync_jobs WHERE status IN ('pending','review') ORDER BY id_job DESC LIMIT 100")->fetchAll();}
    elseif(!in_array($view,['account','welcome','login'],true))fail('Halaman tidak ditemukan.',404);
}catch(Throwable $ex){
    $status=$ex instanceof AppError?$ex->getCode():503;$error=$ex instanceof AppError?$ex->getMessage():'Layanan data sedang tidak tersedia. Silakan coba kembali atau hubungi administrator.';
    if(!$ex instanceof AppError)error_log((string)$ex);
    if($_SERVER['REQUEST_METHOD']==='POST'&&user()) {$_SESSION['error']=$error;$back=match($_POST['action']??''){'save_user'=>'index.php?view=users'.(!empty($_POST['id_user'])?'&edit='.(int)$_POST['id_user']:''),'change_password'=>'index.php?view=account',default=>'index.php?view=detail&id='.rawurlencode((string)($_POST['no_pengajuan']??''))};go($back);}
    http_response_code($status?:422);$view=isset($u)&&$u?'error':'login';$pageData=[];
}
$message=$_SESSION['flash']??null;unset($_SESSION['flash']);$error=$error??$_SESSION['error']??null;unset($_SESSION['error']);render_page($view,$pageData??[],$message,$error);
