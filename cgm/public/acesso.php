<?php
require_once __DIR__.'/../app/bootstrap.php';require_once __DIR__.'/../app/view.php';
try {if(!empty($_SESSION['user_id'])&&user())redirect_to('index.php');}
catch(Throwable $e){error_log('[CGM360 acesso] '.$e);service_error();}
$error=$_SESSION['login_error']??'';unset($_SESSION['login_error']);shell(['mode'=>'login','error'=>$error]);
