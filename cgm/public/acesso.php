<?php
require_once __DIR__.'/../app/bootstrap.php';require_once __DIR__.'/../app/view.php';
if(!empty($_SESSION['user_id'])){try{if(user())redirect_to('index.php');}catch(Throwable $e){$_SESSION=[];}}
$error=$_SESSION['login_error']??'';unset($_SESSION['login_error']);shell(['mode'=>'login','error'=>$error]);
