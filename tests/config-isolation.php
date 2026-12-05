<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

// SPSDP-25: .env values must not enter process state shared by Apache threads.
$before = getenv();
require __DIR__.'/../app/bootstrap.php';
env('WEB_DB_NAME');
env('SIMRS_DB_NAME');
if (getenv() !== $before) {
    fwrite(STDERR, "FAIL: configuration modified the process environment.\n");
    exit(1);
}
echo "CONFIG_ENV_ISOLATION_OK: .env loading leaves the process environment unchanged.\n";
