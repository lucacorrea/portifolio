<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
require_once __DIR__.'/app/reports.php';
$api=is_string($_GET['api']??null)?$_GET['api']:'';
$method=$_SERVER['REQUEST_METHOD']??'GET';
$error='';$user=null;$pdo=null;
try{
    // A única configuração de banco está neste arquivo. Não há instalador nem .env.
    if(!is_file(__DIR__.'/conexao.php'))throw new RuntimeException('CONFIG_MISSING');
    require __DIR__.'/conexao.php';
    if(!$pdo instanceof PDO)throw new RuntimeException('CONFIG_INVALID');
    $user=current_user($pdo);
    if($api===''){
        if($method==='POST'){
            csrf_check($csrf,$_POST['csrf']??null);
            if(($_POST['op']??'')==='logout'){
                $_SESSION=[];session_destroy();header('Location: index.php');exit;
            }
            if(($_POST['op']??'')==='login'){
                $found=login($pdo,txt($_POST['email']??'',190),is_string($_POST['password']??null)&&strlen($_POST['password'])<=1024?$_POST['password']:'');
                if(!$found)fail('E-mail, CPF ou senha inválidos. Após várias tentativas, aguarde 15 minutos.');
                session_regenerate_id(true);$_SESSION['uid']=$found['id'];$_SESSION['csrf']=bin2hex(random_bytes(32));
                header('Location: index.php');exit;
            }
        }
    }else{
        if(!$user)json_response(['ok'=>false,'error'=>'Sessão encerrada. Entre novamente.'],401);
        if($user['must_change']&&$api!=='action')fail('Altere a senha inicial.');
        session_write_close();
        if($api==='offline-session'&&$method==='GET')json_response(['ok'=>true,'uid'=>(string)$user['id'],'csrf'=>$csrf]);
        if($api==='state'&&$method==='GET')json_response(['ok'=>true]+snapshot($pdo,$user));
        if(in_array($api,['report','report-download'],true)&&$method==='GET'){
            $doc=report_document(report($pdo,$user,$_GET),$user,$_GET);
            if($api==='report')json_response(['ok'=>true,'document'=>$doc]);
            $format=$_GET['format']??'';
            if($format==='xlsx'){require_once __DIR__.'/app/report_xlsx.php';$bytes=report_xlsx($doc);$mime='application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';}
            elseif($format==='pdf'){require_once __DIR__.'/app/report_pdf.php';$bytes=report_pdf($doc);$mime='application/pdf';}
            else fail('Formato de relatório inválido.');
            header('Content-Type: '.$mime);header('Content-Disposition: attachment; filename="PrimeBar_relatorio_'.date('Ymd_His').'.'.$format.'"');header('Content-Length: '.strlen($bytes));echo $bytes;exit;
        }
        if($api==='sale'&&$method==='GET'){
            $s=sale($pdo,num($_GET['id']??0,1));can_sale($user,$s);json_response(['ok'=>true,'sale'=>$s]);
        }
        if($api==='receipt-search'&&$method==='GET'){
            json_response(['ok'=>true]+receipt_search($pdo,$user,$_GET['q']??''));
        }
        if($api==='lookup'&&$method==='GET'){
            json_response(['ok'=>true,'sale'=>receipt_lookup($pdo,$user,$_GET['token']??'')]);
        }
        if($api==='order'&&$method==='GET'){
            tables_on($pdo);$o=table_order($pdo,num($_GET['id']??0,1));table_access($user,$o);unset($o['payment_key'],$o['request_id']);
            json_response(['ok'=>true,'order'=>$o]);
        }
        if($api==='action'&&$method==='POST'){
            csrf_check($csrf,$_SERVER['HTTP_X_CSRF_TOKEN']??null);$d=json_body();
            if(($d['op']??'')==='offline_prepare'){allow($user,['CAIXA']);bo_install($pdo);}
            json_response(['ok'=>true]+action($pdo,$user,(string)($d['op']??''),$d));
        }
        json_response(['ok'=>false,'error'=>'Operação não encontrada.'],404);
    }
}catch(Throwable $ex){
    $error=friendly_error($ex);
    if($api!=='')json_response(['ok'=>false,'error'=>$error],$ex instanceof Rule?422:503);
    if(!($ex instanceof Rule))http_response_code(503);
}
$boot=['user'=>$user,'csrf'=>$csrf];
?><!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>PrimeGest | Prime Bar</title><meta name="theme-color" content="#242931"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="PrimeGest"><link rel="manifest" href="manifest.webmanifest"><link rel="icon" type="image/png" href="assets/pwa/icon-192.png"><link rel="apple-touch-icon" href="assets/pwa/apple-touch-icon.png"><script src="assets/offline-store.js?v=130" defer></script><script src="assets/browser-offline.js?v=134" defer></script><script src="assets/pwa.js?v=134" defer></script><link rel="stylesheet" href="assets/style.css?v=134"></head><body>
<?php if(!$user): ?>
<main class="login-shell"><section class="login-info"><div class="mark">P</div><span class="overline">PRIME BAR / GESTÃO COMERCIAL</span><h1>Prime<span>Gest</span></h1><p>Uma operação organizada. Do caixa ao estoque.</p><div class="login-features"><div>01 <strong>Caixas Bar e Boate</strong></div><div>02 <strong>Vendas e retirada de bebidas</strong></div><div>03 <strong>Controle integrado de estoque</strong></div></div><small>V1.34 · Gestão comercial</small></section><section class="login-form"><span class="overline">ACESSO RESTRITO</span><h2>Bem-vindo ao Prime Bar</h2><p class="muted">Entre com suas credenciais de funcionário.</p><?php if($error):?><p class="notice danger" role="alert"><?=h($error)?></p><?php endif;?><form method="post" action="index.php"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="op" value="login"><label>E-mail ou CPF<input name="email" autocomplete="username" data-cpf-mask="login" autocapitalize="none" spellcheck="false" placeholder="E-mail ou 000.000.000-00" required></label><label>Senha<input name="password" type="password" autocomplete="current-password" required id="login-password"></label><label class="check"><input type="checkbox" id="show-password"> Mostrar senha</label><button class="primary full">Entrar no sistema</button></form><div class="pwa-install" data-pwa-install hidden><button type="button" class="pwa-install-button" data-pwa-button aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M12 6v8m-3-3 3 3 3-3M11 18h2"/></svg><span><strong>Instalar aplicativo</strong><small>Adicione o PrimeGest ao seu dispositivo.</small></span></button><div class="pwa-install-help" data-pwa-help hidden role="status"></div></div></section></main><script src="assets/cpf.js?v=115" defer></script><script src="assets/login.js?v=115" defer></script>
<?php else: ?>
<script id="boot" type="application/json"><?=json_encode($boot,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?></script>
<aside id="sidebar"><div class="brand"><div class="mark">P</div><div><strong>PrimeGest</strong><small>PRIME BAR</small></div><button id="close-nav" class="quiet mobile-only" aria-label="Fechar menu">×</button></div><nav id="nav"></nav><div class="side-footer"><form method="post" action="index.php" class="side-logout-form"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="op" value="logout"><button type="submit" class="side-logout"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg><span>Encerrar sessão</span></button></form><small>Prime Bar · V1.34</small></div></aside><button id="overlay" hidden aria-label="Fechar menu"></button>
<div class="workspace"><header class="topbar"><div class="top-left"><button class="quiet mobile-only" id="open-nav" aria-label="Abrir menu">☰</button><div><strong>Prime Bar</strong><small id="location">Painel de gestão</small></div></div><div class="top-right"><span id="connection" class="status">Conectando</span><?php if((admin($user)||$user['role']==='CAIXA')&&!$user['must_change']):?><button type="button" class="secondary" data-do="offline-center" id="offline-center">Offline</button><?php endif;?><button type="button" class="profile-trigger" id="profile-trigger" data-do="account" aria-haspopup="dialog" aria-controls="account-dialog" aria-expanded="false" aria-label="Minha conta: <?=h($user['name'])?>"><span class="account-avatar account-avatar-small" data-account-initials aria-hidden="true">P</span><span class="profile-name"><?=h($user['name'])?></span><svg class="profile-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button></div></header><div id="offline-mode-note" class="pg-offline-note" hidden role="status">Modo offline · Dados locais. Vendas em dinheiro usam a reserva deste caixa; as demais alterações exigem confirmação do servidor.</div><main id="main" class="main"><p>Carregando painel…</p></main><footer>PrimeGest · Prime Bar</footer></div><nav class="bottom-nav" id="bottom-nav"></nav><dialog id="account-dialog" aria-labelledby="account-title"><header class="account-head"><div><span class="overline">MINHA CONTA</span><h2 id="account-title"><?=h($user['name'])?></h2><p id="account-role" class="muted"></p></div><button type="button" class="quiet account-close" data-do="account-close" aria-label="Fechar minha conta" autofocus><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header><div class="account-body"><div class="account-identity"><span class="account-avatar" data-account-initials aria-hidden="true">P</span><div><strong><?=h($user['name'])?></strong><small><?=h($user['email'])?></small></div></div><div class="account-actions"><button type="button" class="account-action" data-do="password"><span class="account-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/></svg></span><span class="account-action-text"><strong>Alterar minha senha</strong><small>Gerencie a segurança do seu acesso.</small></span><svg class="account-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button><button type="button" class="account-action" data-do="identity"><span class="account-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8" cy="11" r="2"/><path d="M5 16a3 3 0 0 1 6 0m3-6h4m-4 4h4"/></svg></span><span class="account-action-text"><strong>Meu CPF</strong><small>Cadastre ou atualize seu CPF de acesso.</small></span><svg class="account-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button><?php if(admin($user)): ?><button type="button" class="account-action" data-do="account-users"><span class="account-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m2-15a3 3 0 0 1 0 6m1 3a5 5 0 0 1 3 5"/></svg></span><span class="account-action-text"><strong>Usuários e permissões</strong><small>Gerencie os acessos do estabelecimento.</small></span><svg class="account-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button><?php endif; ?></div><div class="pwa-install" data-pwa-install hidden><button type="button" class="pwa-install-button" data-pwa-button aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M12 6v8m-3-3 3 3 3-3M11 18h2"/></svg><span><strong>Instalar aplicativo</strong><small>Adicione o PrimeGest ao seu dispositivo.</small></span></button><div class="pwa-install-help" data-pwa-help hidden role="status"></div></div><div class="account-exit"><form method="post" action="index.php"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="op" value="logout"><button type="submit" class="account-action account-logout"><span class="account-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg></span><span class="account-action-text"><strong>Encerrar sessão</strong><small>Sair da sua conta com segurança.</small></span><svg class="account-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button></form></div></div></dialog><dialog id="dialog"><div id="dialog-content"></div></dialog><div id="toast" role="status" hidden></div><div id="print"></div><script src="assets/qr.js" defer></script><script src="assets/cpf.js?v=115" defer></script><script src="assets/system.js?v=134" defer></script>
<?php endif;?></body></html>
