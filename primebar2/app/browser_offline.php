<?php
declare(strict_types=1);
// Only reservations are persisted on the server. No local-server installation.
function bo_available(PDO $db):bool {
    try { one($db,'SELECT shift_id FROM pb_offline_stock LIMIT 1'); return true; }
    catch(PDOException $e){if(($e->errorInfo[0]??'')==='42S02'||(int)($e->errorInfo[1]??0)===1146)return false;throw $e;}
}
function bo_install(PDO $db):void {
    if(bo_available($db))return;
    try{$db->exec("CREATE TABLE IF NOT EXISTS pb_offline_stock (shift_id BIGINT UNSIGNED NOT NULL, product_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, device CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, remaining INT UNSIGNED NOT NULL, price_cents BIGINT UNSIGNED NOT NULL, cost_cents BIGINT UNSIGNED NOT NULL, product_name VARCHAR(120) NOT NULL, PRIMARY KEY(shift_id,product_id), KEY(product_id), FOREIGN KEY(shift_id) REFERENCES pb_shifts(id), FOREIGN KEY(product_id) REFERENCES pb_products(id), FOREIGN KEY(user_id) REFERENCES pb_users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");}catch(PDOException $e){fail('Não foi possível preparar a tabela de reservas offline. Suporte: confira a permissão CREATE ou aplique database/migration_offline.sql.','PB-OFF-010');}
}
function bo_reserved(PDO $db,int $product):int {
    if(!bo_available($db))return 0;
    return (int)(one($db,'SELECT COALESCE(SUM(remaining),0) n FROM pb_offline_stock WHERE product_id=?',[$product])['n']??0);
}
function bo_prepare(PDO $db,array $u,array $d):array {
    $st=station($u,$d['station']??0);$device=rid($d['device']??null);$s=shift($db,$st);$sid=(int)$s['id'];
    $old=rows($db,'SELECT * FROM pb_offline_stock WHERE shift_id=?',[$sid]);
    if($old&&((int)$old[0]['user_id']!==(int)$u['id']||$old[0]['device']!==$device))fail('Este turno já tem uma reserva offline em outro aparelho. Use o aparelho original.','PB-OFF-011');
    // Fixed per-shift quota: leave stock available for connected stations. No silent expiration.
    if(!$old){foreach(rows($db,'SELECT * FROM pb_products WHERE active=1 AND stock>1 ORDER BY id') as $p){$free=(int)$p['stock']-bo_reserved($db,(int)$p['id']);$qty=$free>=2?min(30,max(1,intdiv($free,3))):0;if(!$qty)continue;
      run($db,'INSERT INTO pb_offline_stock(shift_id,product_id,user_id,device,remaining,price_cents,cost_cents,product_name) VALUES(?,?,?,?,?,?,?,?)',[$sid,$p['id'],$u['id'],$device,$qty,$p['price_cents'],$p['cost_cents'],$p['name']]);}}
    $products=rows($db,'SELECT r.product_id id,r.product_name name,p.category,p.barcode,r.price_cents price,r.remaining stock FROM pb_offline_stock r JOIN pb_products p ON p.id=r.product_id WHERE r.shift_id=? ORDER BY r.product_name',[$sid]);
    return ['reservation'=>['station'=>$st,'shift'=>$sid,'uid'=>(string)$u['id'],'operator'=>$u['name'],'device'=>$device,'products'=>$products]];
}
function bo_release(PDO $db,array $u,int $sid,mixed $device):void {
    if(!bo_available($db))return;
    $r=one($db,'SELECT user_id,device FROM pb_offline_stock WHERE shift_id=? LIMIT 1',[$sid]);if(!$r)return;
    if((int)$r['user_id']!==(int)$u['id']||!is_string($device)||!hash_equals($r['device'],$device))fail('Existe reserva offline neste turno. Sincronize e feche pelo aparelho original.','PB-OFF-012');
    run($db,'DELETE FROM pb_offline_stock WHERE shift_id=?',[$sid]);
}
function bo_take(PDO $db,array $u,int $sid,array $d,int $id,int $qty):array {
    $device=rid($d['offline_device']??null);
    $r=one($db,'SELECT * FROM pb_offline_stock WHERE shift_id=? AND product_id=? AND user_id=? AND device=?',[$sid,$id,$u['id'],$device]);
    if(!$r||(int)$r['remaining']<$qty)fail('Reserva offline insuficiente ou inexistente. Venda preservada para conferência.','PB-OFF-013');
    run($db,'UPDATE pb_offline_stock SET remaining=remaining-? WHERE shift_id=? AND product_id=?',[$qty,$sid,$id]);
    return $r;
}
function bo_token(string $request):string{if(!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D',$request))fail('Identificador offline inválido.','PB-OFF-017');return strtoupper(substr(str_replace('-','',$request),0,16));}
