<?php
require_once __DIR__.'/../app/modules.php';require_once __DIR__.'/../app/view.php';
try{$u=require_login();shell(['mode'=>'app','state'=>snapshot($u)]);}catch(Throwable $e){error_log('[CGM360 carregamento] '.$e);service_error();}
