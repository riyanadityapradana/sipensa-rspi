<?php
declare(strict_types=1);
function login_user(string $username,string $password): void {
    $username=mb_substr(trim($username),0,50);$ip=$_SERVER['REMOTE_ADDR']??'cli';$keys=[hash('sha256',$username.'|'.$ip),hash('sha256','ip|'.$ip)];
    foreach($keys as $key){$r=sql(db(),'SELECT * FROM login_attempts WHERE attempt_key=?',[$key])->fetch();if($r&&$r['locked_until']&&strtotime($r['locked_until'])>time())fail('Terlalu banyak percobaan. Coba kembali dalam 15 menit.',429);}
    $u=sql(db(),'SELECT * FROM web_users WHERE username=?',[$username])->fetch();
    $valid=password_verify($password,$u['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
    if(!$u||!$u['is_active']||!$valid){foreach($keys as $i=>$key){$limit=$i===0?5:25;sql(db(),"INSERT INTO login_attempts(attempt_key,failures,updated_at) VALUES(?,1,NOW()) ON DUPLICATE KEY UPDATE failures=IF(updated_at<DATE_SUB(NOW(),INTERVAL 15 MINUTE),1,failures+1),updated_at=NOW()",[$key]);sql(db(),"UPDATE login_attempts SET locked_until=DATE_ADD(NOW(),INTERVAL 15 MINUTE) WHERE attempt_key=? AND failures>=?",[$key,$limit]);}fail('Username atau password tidak sesuai.',401);}
    sql(db(),'DELETE FROM login_attempts WHERE attempt_key=?',[$keys[0]]);session_regenerate_id(true);$_SESSION['uid']=$u['id_user'];$_SESSION['sv']=$u['session_version'];$_SESSION['csrf']=bin2hex(random_bytes(32));
}
function change_password(array $input): void {
    if(!user())fail('Silakan masuk.',401);$u=sql(db(),'SELECT password_hash FROM web_users WHERE id_user=?',[user()['id_user']])->fetch();
    if(!password_verify((string)($input['current_password']??''),$u['password_hash']))fail('Password saat ini tidak sesuai.');
    $p=(string)($input['new_password']??'');if(strlen($p)<5||strlen($p)>128)fail('Password baru harus 5–128 karakter.');if($p!==($input['confirm_password']??''))fail('Konfirmasi password tidak sesuai.');if(password_verify($p,$u['password_hash']))fail('Gunakan password baru yang berbeda.');
    db()->beginTransaction();try{sql(db(),'UPDATE web_users SET password_hash=?,must_change_password=0,session_version=session_version+1,updated_at=? WHERE id_user=?',[password_hash($p,PASSWORD_DEFAULT),now(),user()['id_user']]);audit(null,'AUTH_PASSWORD_CHANGE','Ganti password akun sendiri');db()->commit();}catch(Throwable $e){db()->rollBack();throw $e;}
    $_SESSION['sv']++;session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));
}
