<?php
require_once __DIR__.'/../app/modules.php';require_once __DIR__.'/../app/view.php';
try{$u=require_login();shell(['mode'=>'app','state'=>snapshot($u)]);}catch(Throwable $e){error_log('[CGM360] '.$e);$_SESSION=[];$_SESSION['login_error']='Não foi possível carregar o sistema. Verifique a instalação e o banco de dados.';redirect_to('acesso.php');}
