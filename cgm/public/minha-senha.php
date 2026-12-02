<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/view.php';
$u = require_login();
$error = $_SESSION['password_error'] ?? '';
unset($_SESSION['password_error']);
shell(['mode'=>'password','error'=>$error,'canReturnToPanel'=>(int)$u['must_change_password'] === 0]);
