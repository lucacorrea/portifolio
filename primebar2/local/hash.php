<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../app/security.php';
$p=getenv('PG_SETUP_PASSWORD',true);
if(!is_string($p)||strlen($p)<16)exit(1);
echo strong_hash($p);
