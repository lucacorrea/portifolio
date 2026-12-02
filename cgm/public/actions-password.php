<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/auth.php';
$u = user();
if (!$u) redirect_to('acesso.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect_to('minha-senha.php');
try {
    verify_csrf();
    foreach(['old','new','confirm'] as $k)if(!isset($_POST[$k])||!is_string($_POST[$k])||strlen($_POST[$k])>256)throw new HttpError('Senha inválida.');
    change_my_password($u,$_POST['old'],$_POST['new'],$_POST['confirm']);
    $_SESSION['profile_notice'] = 'Senha atualizada com sucesso.';
    redirect_to('index.php');
} catch (Throwable $e) {
    error_log('[CGM360 password] ' . $e->getMessage());
    $_SESSION['password_error'] = $e instanceof HttpError ? $e->getMessage() : 'Não foi possível atualizar a senha.';
    redirect_to('minha-senha.php');
}
