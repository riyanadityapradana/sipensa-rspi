<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';

// SPSDP-28: metadata-only change, no UPDATE of existing account flags/passwords.
try {
    $name = env('WEB_DB_NAME');
    if (!in_array(env('WEB_DB_HOST'), ['127.0.0.1','localhost','::1'], true) || !preg_match('/^sipensa_[a-z0-9_]+$/', $name)) {
        throw new RuntimeException('Target harus database SIPENSA lokal.');
    }
    $d = db();
    $readDefault = static function () use ($d, $name): string {
        $row = sql($d, 'SELECT COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?', [$name, 'web_users', 'must_change_password'])->fetch();
        if (!$row) throw new RuntimeException('Kolom must_change_password tidak ditemukan.');
        return trim((string)$row['COLUMN_DEFAULT'], "\"'");
    };
    $before = $readDefault();
    $apply = in_array('--apply', $argv, true);
    $changed = false;
    if ($apply && $before !== '0') {
        $d->exec('SET SESSION lock_wait_timeout=5');
        $d->exec('ALTER TABLE web_users ALTER COLUMN must_change_password SET DEFAULT 0');
        $changed = true;
    }
    echo json_encode(['database'=>$name, 'mode'=>$apply?'apply':'check', 'default_before'=>$before, 'default_after'=>$readDefault(), 'schema_changed'=>$changed, 'existing_accounts_updated'=>0], JSON_PRETTY_PRINT)."\n";
} catch (Throwable $e) {
    fwrite(STDERR, "PASSWORD_DEFAULT_MIGRATION_FAILED: ".($e instanceof PDOException?'Pemeriksaan/perubahan metadata gagal (kode '.$e->getCode().').':$e->getMessage())."\n");
    exit(1);
}
