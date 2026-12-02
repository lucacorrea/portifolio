<?php
function service_error(): never {
 http_response_code(503);header('Retry-After: 30');shell(['mode'=>'error','error'=>'Não foi possível carregar os dados do sistema. A sessão não foi encerrada. Verifique a instalação do banco e tente novamente.']);exit;
}
function shell(array $boot): void {
 global $CGM_CSP_NONCE;
 $boot['csrf']=csrf_token();
 // Identificador opaco, vinculado à sessão, para restaurar somente a navegação.
 $boot['navigationScope']=hash_hmac('sha256','cgm-navigation-v1',$boot['csrf']);$boot['error']=$boot['error']??'';
 ?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#142851"><title>CGM360 | Controladoria Geral do Município de Coari</title><link rel="stylesheet" href="assets/style.css?v=1.0-rc2.10"><script nonce="<?= htmlspecialchars($CGM_CSP_NONCE) ?>">window.CGM_BOOT=<?= json_encode($boot,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE) ?>;</script><script defer src="assets/data.js?v=1.0-rc2.10"></script><script defer src="assets/app.js?v=1.0-rc2.10"></script></head><body><div id="app"></div><div id="overlay"></div><div id="toast" role="status" aria-live="polite"></div><noscript>Ative o JavaScript para utilizar o CGM360.</noscript></body></html><?php
}
