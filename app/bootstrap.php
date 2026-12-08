<?php
declare(strict_types=1);
const ROOT = __DIR__ . '/..';
function env(string $key, string $default = ''): string {
    // Keep .env values inside this request. putenv() mutates process state on
    // threaded Apache: another image request can restore/remove those values.
    static $fileValues = null;
    if ($fileValues === null) {
        $fileValues = [];
        if (is_file(ROOT.'/.env')) foreach (file(ROOT.'/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
            [$k,$v] = explode('=', $line, 2);
            $fileValues[trim($k)] = trim(trim($v), "\"'");
        }
    }
    // Deployment/test environment variables retain precedence over the file.
    $value = getenv($key);
    return $value === false ? ($fileValues[$key] ?? $default) : $value;
}
date_default_timezone_set(env('APP_TIMEZONE','Asia/Makassar'));
function storage_root(): string {return env('STORAGE_PATH')?:ROOT.'/storage';}
ini_set('display_errors','0'); ini_set('log_errors','1');
if (is_dir(storage_root())) ini_set('error_log', storage_root().'/error.log');
function db(string $kind = 'WEB', bool $serverOnly = false): PDO {
    static $pool=[]; $key=$kind.($serverOnly?'server':''); if(isset($pool[$key]))return $pool[$key];
    $host=env($kind.'_DB_HOST','127.0.0.1');$port=(int)env($kind.'_DB_PORT','3306');$name=env($kind.'_DB_NAME','sipensa_rspi');
    if(!preg_match('/^[a-zA-Z0-9_]+$/',$name))throw new RuntimeException('Nama database tidak valid.');
    $p=new PDO("mysql:host=$host;port=$port;".($serverOnly?'':"dbname=$name;").'charset=utf8mb4',env($kind.'_DB_USER','root'),env($kind.'_DB_PASS'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);
    $p->exec("SET SESSION time_zone = '+08:00'");return $pool[$key]=$p;
}
function sql(PDO $db,string $sql,array $args=[]): PDOStatement {$s=$db->prepare($sql);$s->execute($args);return $s;}
function e(mixed $s): string {return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function money(mixed $v): string {$amount=round((float)$v,2);return 'Rp '.number_format($amount,$amount===round($amount)?0:2,',','.');}
function fail(string $message,int $status=422): never {throw new AppError($message,$status);}
class AppError extends RuntimeException {}
function go(string $url): never {header('Location: '.$url);exit;}
function now(): string {return date('Y-m-d H:i:s');}
function start_session(): void {
    if(session_status()===PHP_SESSION_ACTIVE)return;
    $path=env('SESSION_PATH')?:ROOT.'/storage/sessions';if(!is_dir($path)&&!mkdir($path,0700,true)&&!is_dir($path))throw new RuntimeException('Session storage unavailable');
    session_save_path($path);session_name('sipensa_session');ini_set('session.use_strict_mode','1');
    session_set_cookie_params(['lifetime'=>0,'path'=>rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/')), '/').'/', 'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);session_start();
    if(isset($_SESSION['last_seen'])&&time()-$_SESSION['last_seen']>3600){$_SESSION=[];session_regenerate_id(true);}$_SESSION['last_seen']=time();
    if(!isset($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
}
function csrf(): string {return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';}
function check_csrf(): void {if(!hash_equals($_SESSION['csrf']??'',(string)($_POST['csrf']??$_SERVER['HTTP_X_CSRF_TOKEN']??'')))fail('Sesi formulir berakhir. Muat ulang halaman.',419);}
function user(): ?array {
    static $loaded=false,$u=null;if($loaded)return $u;$loaded=true;
    if(empty($_SESSION['uid']))return null;
    $u=sql(db(),'SELECT id_user,nik,nama_tampilan,username,keterangan_jabatan,is_active,must_change_password,session_version FROM web_users WHERE id_user=?',[$_SESSION['uid']])->fetch()?:null;
    if(!$u||!$u['is_active']||($u['session_version']!==($_SESSION['sv']??null))){unset($_SESSION['uid']);return $u=null;}
    $u['permissions']=sql(db(),'SELECT kode_permission FROM user_permissions WHERE id_user=?',[$u['id_user']])->fetchAll(PDO::FETCH_COLUMN);return $u;
}
function can(string $p): bool {return in_array($p,user()['permissions']??[],true);}
function require_permission(string $p): void {if(!user())fail('Silakan masuk terlebih dahulu.',401);if(!can($p))fail('Anda tidak memiliki izin untuk fitur ini.',403);}
function actor(): string {$nik=user()['nik']??'';if(!$nik)fail('Hubungkan akun Anda ke NIK pegawai melalui Manajemen User sebelum melakukan tindakan.');return $nik;}
function text_input(array $a,string $key,int $max,bool $required=false): string {$v=trim((string)($a[$key]??''));if(($required&&$v==='')||mb_strlen($v)>$max)fail('Isian '.str_replace('_',' ',$key).' tidak valid (maksimal '.$max.' karakter).');return $v;}
function decimal_input(array $a,string $key): string {$v=trim((string)($a[$key]??''));if(!preg_match('/^\d{1,13}(?:\.\d{1,2})?$/',$v))fail('Nominal '.str_replace('_',' ',$key).' harus angka positif, maksimal 2 desimal.');return $v;}
function permissions_catalog(): array {return [
 'MONITORING_SUMMARY_VIEW'=>['Monitoring','Lihat ringkasan monitoring'], 'PENGAJUAN_QUEUE_VIEW'=>['Pengajuan','Lihat seluruh antrean'], 'PENGAJUAN_FILTER_PJ_APPROVED'=>['Pengajuan','Lihat/filter Disetujui PJ'], 'PENGAJUAN_DETAIL_VIEW'=>['Pengajuan','Lihat detail pengajuan'],
 'LAMPIRAN_SURVEI_VIEW'=>['Lampiran','Lihat foto survei'], 'LAMPIRAN_SURVEI_UPLOAD'=>['Lampiran','Unggah/hapus foto survei'], 'LAMPIRAN_BAST_VIEW'=>['Lampiran','Lihat bukti serah terima'], 'LAMPIRAN_BAST_UPLOAD'=>['Lampiran','Unggah/hapus bukti serah terima'],
 'VERIFIKASI_PJ_ACTION'=>['Verifikasi','Verifikasi teknis PJ'], 'VALIDASI_KEUANGAN_VIEW'=>['Keuangan','Lihat validasi Keuangan'], 'VALIDASI_KEUANGAN_ACTION'=>['Keuangan','Validasi anggaran'], 'TINDAK_LANJUT_UPDATE'=>['Pelaksanaan','Perbarui progres dan realisasi'], 'TINDAK_LANJUT_CLOSE'=>['Pelaksanaan','Tutup pekerjaan menjadi Selesai'], 'LAPORAN_REKAP_VIEW'=>['Laporan','Lihat/ekspor rekapitulasi'], 'USER_MANAGEMENT_MANAGE'=>['Administrasi','Kelola akun dan hak akses'] ];}
require_once __DIR__.'/service.php';
require_once __DIR__.'/sync.php';
require_once __DIR__.'/execution.php';
require_once __DIR__.'/execution-tracking.php';
