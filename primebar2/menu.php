<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');
$token=is_string($_GET['t']??null)?$_GET['t']:'';
$api=isset($_GET['api']);$table=null;$error='';$pdo=null;
try{
    if(!is_file(db_config_path()))throw new RuntimeException('CONFIG_MISSING');
    require db_config_path();
    if(!$pdo instanceof PDO)throw new RuntimeException('CONFIG_INVALID');
    session_write_close();
    if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
        hybrid_writable();
        if(!$api)fail('Operação inválida.');csrf_check($csrf,$_SERVER['HTTP_X_CSRF_TOKEN']??null);$d=json_body();
        $pdo->beginTransaction();if(!one($pdo,'SELECT revision FROM pb_guard WHERE id=1 FOR UPDATE'))fail('Banco incompleto: registro de controle ausente.','PB-BD-001');
        $table=table_by_token($pdo,$token);$order=create_table_order($pdo,$table,$d);
        run($pdo,'UPDATE pb_guard SET revision=revision+1 WHERE id=1');$pdo->commit();
        json_response(['ok'=>true,'id'=>$order['id'],'total'=>$order['total_cents'],'status'=>$order['status']]);
    }
    if(hybrid_mirror())hybrid_writable();
    $table=table_by_token($pdo,$token);
    if($api)json_response(['ok'=>true,'table'=>$table['name'],'products'=>rows($pdo,'SELECT id,name,category,price_cents,stock FROM pb_products WHERE active=1 AND stock>0 ORDER BY category,name')]);
}catch(Throwable $ex){
    if($pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();
    $diagnostic=friendly_error($ex);
    $error=$ex instanceof Rule?$diagnostic:'Cardápio temporariamente indisponível. '.substr($diagnostic,strrpos($diagnostic,'(Ref.')); 
    if($api)json_response(['ok'=>false,'error'=>$error],$ex instanceof Rule?422:503);
    http_response_code($ex instanceof Rule?404:503);
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Cardápio | Prime Bar</title><link rel="stylesheet" href="assets/style.css?v=115"></head><body><main class="menu-page"><header><div class="brand" style="margin:0 0 20px"><span class="mark">P</span><div><strong>Prime Bar</strong><small style="color:#8c642b">CARDÁPIO DIGITAL</small></div></div><?php if($table&&!$error):?><h1><?=h($table['name'])?></h1><p>Escolha suas bebidas e envie seu pedido. O pagamento é realizado no caixa antes da retirada.</p><?php endif;?></header><?php if($error):?><div class="panel notice warn"><?=h($error)?></div><?php else:?><p id="menu-status" class="notice" role="status">Carregando cardápio…</p><div class="pos-grid"><section class="panel"><h2>Bebidas e produtos</h2><div id="menu-products" class="products"></div></section><section class="panel cart-panel"><h2>Meu pedido</h2><div id="menu-cart"></div><label>Observação (opcional)<input id="menu-note" maxlength="200"></label><button class="primary full" id="menu-send" disabled>Enviar pedido</button></section></div><script id="menu-boot" type="application/json"><?=json_encode(['token'=>$token,'csrf'=>$csrf],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script><script src="assets/offline-store.js?v=132" defer></script><script src="assets/menu.js?v=132" defer></script><?php endif;?></main></body></html>
