<?php
// Used only by the local built-in PHP test server.
if(PHP_SAPI!=='cli-server'){http_response_code(404);exit;}
if(is_file(__DIR__.'/artifacts/sync-enabled'))putenv('SIMRS_SYNC_ENABLED=1');
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if(preg_match('#^/(\.env|\.local|app/|bin/|tests/|storage/|database/|library/|vendor/)#',$path)){http_response_code(403);exit;}
return false;
