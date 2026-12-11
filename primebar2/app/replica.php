<?php
declare(strict_types=1);
// Explicit schema: order parents before children; reverse for deletes.
function replica_schema():array {return [
 'pb_guard'=>['id revision','id'],
 'pb_stations'=>['id name','id'],
 'pb_users'=>['id name email password_hash role station_id active must_change','id'],
 'pb_products'=>['id name category barcode price_cents cost_cents stock min_stock active created_at','id'],
 'pb_shifts'=>['id station_id opened_by opened_at opening_cents closed_by closed_at counted_cents expected_cents','id'],
 'pb_sales'=>['id request_id token station_id shift_id user_id total_cents method received_cents status created_at cancelled_at cancelled_by cancel_reason','id'],
 'pb_sale_items'=>['id sale_id product_id product_name qty unit_cents cost_cents delivered','id'],
 'pb_stock_moves'=>['id product_id user_id sale_id kind delta balance_after reason created_at','id'],
 'pb_deliveries'=>['id request_id item_id user_id qty created_at','id'],
 'pb_cash_moves'=>['id shift_id user_id kind amount_cents reason created_at','id'],
 'pb_audit'=>['id user_id action detail created_at','id'],
 'pb_features'=>['id tables_enabled menu_enabled','id'],
 'pb_tables'=>['id name station_id token active','id'],
 'pb_table_orders'=>['id table_id station_id table_name request_id payment_key source status total_cents note created_by resolved_by resolved_at reason sale_id created_at','id'],
 'pb_table_order_items'=>['order_id product_id product_name qty unit_cents','order_id product_id'],
 'pb_user_identity'=>['user_id cpf_index cpf_encrypted','user_id'],
];}
function replica_columns(string $s):array{return explode(' ',$s);}
function replica_names(string $s):string{return implode(',',array_map(fn($v)=>'`'.$v.'`',replica_columns($s)));}
function replica_encode(array $a):string{return json_encode($a,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);}
function replica_digest(array $a):string{return hash('sha256',replica_encode($a));}
function replica_schema_check(PDO $db):void {
    foreach(replica_schema() as $t=>[$cols,$pk]){
        $actual=$db->query('SHOW FULL COLUMNS FROM `'.$t.'`')->fetchAll(PDO::FETCH_ASSOC);
        $names=array_column($actual,'Field');$expected=replica_columns($cols);if($t==='pb_shifts')$expected[]='open_station';
        sort($names);sort($expected);if($names!==$expected)throw new RuntimeException('PB-SYNC-006');
        $q=$db->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');$q->execute([$t]);if(strcasecmp((string)$q->fetchColumn(),'InnoDB')!==0)throw new RuntimeException('PB-SYNC-006');
    }
}
function replica_read(PDO $db):array {
    $out=[];foreach(replica_schema() as $t=>[$cols,$pk]){
        $q=$db->query('SELECT '.replica_names($cols).' FROM `'.$t.'` ORDER BY '.replica_names($pk));$out[$t]=[];
        while($r=$q->fetch(PDO::FETCH_NUM))$out[$t][]=array_map(fn($v)=>$v===null?null:(string)$v,$r);
    }return $out;
}
function replica_validate(array $a):void {
    if(array_keys($a)!==array_keys(replica_schema()))throw new RuntimeException('PB-SYNC-006');
    foreach(replica_schema() as $t=>[$cols,$pk]){
        if(!is_array($a[$t])||!array_is_list($a[$t]))throw new RuntimeException('PB-SYNC-006');
        foreach($a[$t] as $r){if(!is_array($r)||!array_is_list($r)||count($r)!==count(replica_columns($cols)))throw new RuntimeException('PB-SYNC-006');foreach($r as $v)if($v!==null&&!is_string($v))throw new RuntimeException('PB-SYNC-006');}
    }
    if(count($a['pb_guard'])!==1||$a['pb_guard'][0][0]!=='1'||!preg_match('/^(0|[1-9][0-9]{0,19})$/D',$a['pb_guard'][0][1]??''))throw new RuntimeException('PB-SYNC-006');
    if(count($a['pb_features'])!==1||$a['pb_features'][0][0]!=='1'||array_column($a['pb_stations'],0)!==['1','2']||!$a['pb_users'])throw new RuntimeException('PB-SYNC-006');
}
function replica_revision(array $a):string{return $a['pb_guard'][0][1];}
function replica_older(string $a,string $b):bool{return strlen($a)<strlen($b)||(strlen($a)===strlen($b)&&strcmp($a,$b)<0);}
function replica_decision(array $current,array $incoming,string $base):string {
    $old=replica_digest($current);$new=replica_digest($incoming);
    if(hash_equals($old,$new))return 'same'; // lost acknowledgement / first pairing
    if(!preg_match('/^[a-f0-9]{64}$/D',$base)||!hash_equals($old,$base)||replica_older(replica_revision($incoming),replica_revision($current)))return 'conflict';
    return 'apply';
}
function replica_snapshot(PDO $db):array {
    replica_schema_check($db);$db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');$db->beginTransaction();
    try{$a=replica_read($db);replica_validate($a);$db->commit();return $a;}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function replica_apply(PDO $db,array $incoming,string $base):array {
    replica_validate($incoming);replica_schema_check($db);
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');$db->beginTransaction();
    try{
        $guard=$db->query('SELECT revision FROM pb_guard WHERE id=1 FOR UPDATE')->fetchColumn();if($guard===false)throw new RuntimeException('PB-SYNC-006');
        $current=replica_read($db);replica_validate($current);$decision=replica_decision($current,$incoming,$base);
        if($decision==='conflict')throw new RuntimeException('PB-SYNC-002');
        if($decision==='apply'){
            foreach(array_reverse(array_keys(replica_schema())) as $t)if($t!=='pb_guard')$db->exec('DELETE FROM `'.$t.'`');
            foreach(replica_schema() as $t=>[$cols,$pk]){
                if($t==='pb_guard')continue;
                $q=$db->prepare('INSERT INTO `'.$t.'` ('.replica_names($cols).') VALUES ('.implode(',',array_fill(0,count(replica_columns($cols)),'?')).')');
                foreach($incoming[$t] as $r)$q->execute($r);
            }
            $q=$db->prepare('UPDATE pb_guard SET revision=? WHERE id=1');$q->execute([replica_revision($incoming)]);
            // Verify exact contents before committing; foreign keys stay enabled.
            if(!hash_equals(replica_digest($incoming),replica_digest(replica_read($db))))throw new RuntimeException('PB-SYNC-006');
        }
        $db->commit();return ['digest'=>replica_digest($incoming),'revision'=>replica_revision($incoming)];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
