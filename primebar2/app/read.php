<?php
declare(strict_types=1);
function snapshot(PDO $db,array $u):array{
$db->beginTransaction();try{$a=admin($u);$cash=$a||$u['role']==='CAIXA';$inv=$a||$u['role']==='ESTOQUE';$delivery=$cash||$u['role']==='ENTREGA';$guard=one($db,'SELECT revision FROM pb_guard WHERE id=1');if(!$guard)fail('Banco incompleto: registro de controle ausente.','PB-BD-001');$out=['user'=>$u,'revision'=>$guard['revision'],'time'=>date('H:i:s'),'products'=>[],'shifts'=>[],'sales'=>[],'users'=>[],'pending'=>0];
if($cash||$inv){$fields=$inv?'*':'id,name,category,barcode,price_cents,stock,min_stock,active';$out['products']=rows($db,"SELECT $fields FROM pb_products ".($inv?'':'WHERE active=1 ').'ORDER BY name');}
if($cash&&bo_available($db)){$reserved=[];foreach(rows($db,'SELECT product_id,SUM(remaining) qty FROM pb_offline_stock GROUP BY product_id') as $r)$reserved[(int)$r['product_id']]=(int)$r['qty'];foreach($out['products'] as &$p)$p['available_stock']=max(0,(int)$p['stock']-($reserved[(int)$p['id']]??0));unset($p);}
if($cash){$where=$a?'':' AND station_id=?';$p=$a?[]:[$u['station_id']];foreach(rows($db,'SELECT * FROM pb_shifts WHERE closed_at IS NULL'.$where,$p) as $s)$out['shifts'][(int)$s['station_id']]=summary($db,$s);$out['sales']=[];foreach($a?[1,2]:[(int)$u['station_id']] as $stationId){$out['sales']=array_merge($out['sales'],rows($db,"SELECT s.id,s.station_id,s.total_cents,s.method,s.status,s.created_at,u.name operator,(SELECT COALESCE(SUM(i.qty-i.delivered),0) FROM pb_sale_items i WHERE i.sale_id=s.id) pending FROM pb_sales s JOIN pb_users u ON u.id=s.user_id WHERE s.station_id=? ORDER BY s.id DESC LIMIT 100",[$stationId]));}usort($out['sales'],fn($x,$y)=>(int)$y['id']<=>(int)$x['id']);}
if($delivery){$st=delivery_station($u);$out['pending']=one($db,"SELECT COUNT(DISTINCT s.id) n FROM pb_sales s JOIN pb_sale_items i ON i.sale_id=s.id WHERE s.status='PAGA' AND i.qty>i.delivered".($st!==null?' AND s.station_id=?':''),$st!==null?[$st]:[])['n'];}
if($a)$out['users']=rows($db,'SELECT u.id,u.name,u.email,u.role,u.station_id,u.active,u.must_change,(i.user_id IS NOT NULL) has_cpf FROM pb_users u LEFT JOIN pb_user_identity i ON i.user_id=u.id ORDER BY u.name');$out+=table_snapshot($db,$u);$db->commit();return $out;}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}}
function date_arg(mixed $v):string{if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))fail('Data inválida.');$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)fail('Data inválida.');return $v;}
function report(PDO $db,array $u,array $d):array{allow($u,['ESTOQUE','CAIXA']);$start=date_arg($d['start']??date('Y-m-d'));$end=date_arg($d['end']??$start);if($start>$end||(new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days>366)fail('Selecione período de até 367 dias.');$until=(new DateTimeImmutable($end))->modify('+1 day')->format('Y-m-d');$st=num($d['station']??0,0,2);if($u['role']==='CAIXA')$st=(int)$u['station_id'];$scope=$d['scope']??'all';$p=[$start,$until];$out=['stock'=>[],'moves'=>[],'sales'=>[],'salesTotals'=>[],'shifts'=>[],'limited'=>false];$db->beginTransaction();try{
if(in_array($scope,['all','stock'],true)&&(admin($u)||$u['role']==='ESTOQUE')){$out['stock']=rows($db,"SELECT p.*,COALESCE(m.entries,0) entries,COALESCE(m.losses,0) losses,COALESCE(m.adjustments,0) adjustments,COALESCE(m.sold,0) sold,COALESCE(m.reversed,0) reversed FROM pb_products p LEFT JOIN (SELECT product_id,SUM(CASE WHEN kind='ENTRADA' THEN delta ELSE 0 END) entries,SUM(CASE WHEN kind='PERDA' THEN -delta ELSE 0 END) losses,SUM(CASE WHEN kind='AJUSTE' THEN delta ELSE 0 END) adjustments,SUM(CASE WHEN kind='VENDA' THEN -delta ELSE 0 END) sold,SUM(CASE WHEN kind='ESTORNO' THEN delta ELSE 0 END) reversed FROM pb_stock_moves WHERE created_at>=? AND created_at<? GROUP BY product_id) m ON p.id=m.product_id ORDER BY p.name",$p);$out['moves']=rows($db,'SELECT m.*,p.name product,u.name operator FROM pb_stock_moves m JOIN pb_products p ON p.id=m.product_id JOIN pb_users u ON u.id=m.user_id WHERE m.created_at>=? AND m.created_at<? ORDER BY m.id DESC LIMIT 1001',$p);}
if(in_array($scope,['all','sales','cash'],true)&&(admin($u)||$u['role']==='CAIXA')){$filter=$st?' AND s.station_id=?':'';$args=$st?[...$p,$st]:$p;if($scope!=='cash'){$out['salesTotals']=rows($db,"SELECT station_id,method,COUNT(*) count,SUM(total_cents) total FROM pb_sales s WHERE s.created_at>=? AND s.created_at<? AND s.status='PAGA' $filter GROUP BY station_id,method",$args);$out['sales']=rows($db,"SELECT s.id,s.station_id,s.created_at,s.status,s.method,s.total_cents,u.name operator FROM pb_sales s JOIN pb_users u ON u.id=s.user_id WHERE s.created_at>=? AND s.created_at<? $filter ORDER BY s.id DESC LIMIT 1001",$args);}if($scope!=='sales')$out['shifts']=rows($db,"SELECT s.*,u.name operator FROM pb_shifts s JOIN pb_users u ON u.id=s.opened_by WHERE s.opened_at>=? AND s.opened_at<? $filter ORDER BY s.id DESC LIMIT 1001",$args);}
foreach(['moves','sales','shifts'] as $k){if(count($out[$k])>1000){$out['limited']=true;$out[$k]=array_slice($out[$k],0,1000);}}$db->commit();return $out;}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}}

/** Busca autorizada de comprovantes: sem efeitos sobre vendas ou estoque. */
function receipt_search(PDO $db,array $u,mixed $raw):array{
    $st=delivery_station($u);
    if(!is_string($raw)||strlen($raw)>40)fail('Pesquisa inválida.');
    $raw=trim($raw);
    if($raw==='')return ['matches'=>[],'more'=>false];
    $idOnly=str_starts_with($raw,'#');
    $q=strtoupper(preg_replace('/[\s-]+/','',$idOnly?substr($raw,1):$raw));
    if($q==='')return ['matches'=>[],'more'=>false];
    if(!preg_match($idOnly?'/^[0-9]{1,20}$/D':'/^[A-F0-9]{1,16}$/D',$q))fail('Informe o número da venda ou parte do código de retirada.');
    $numeric=ctype_digit($q);
    $id=$numeric?(ltrim($q,'0')?:'0'):'';
    $filters=[];$params=[];
    if($numeric){$filters[]='CAST(s.id AS CHAR) LIKE ?';$params[]=$id.'%';}
    if(!$idOnly){$filters[]='s.token LIKE ?';$params[]='%'.$q.'%';}
    $where=implode(' OR ',$filters);
    $scope=$st!==null?' AND s.station_id=?':'';if($st!==null)$params[]=$st;
    $matches=rows($db,"SELECT s.id,s.token,s.station_id,s.status,s.created_at,s.total_cents,(SELECT COALESCE(SUM(i.qty-i.delivered),0) FROM pb_sale_items i WHERE i.sale_id=s.id) pending FROM pb_sales s WHERE ($where)$scope AND s.status='PAGA' AND EXISTS (SELECT 1 FROM pb_sale_items i WHERE i.sale_id=s.id AND i.qty>i.delivered) ORDER BY CASE WHEN s.token=? THEN 0 WHEN CAST(s.id AS CHAR)=? THEN 1 ELSE 2 END,s.id DESC LIMIT 16",[...$params,$idOnly?'':$q,$id]);
    return ['matches'=>array_slice($matches,0,15),'more'=>count($matches)>15];
}

/** Consulta por código completo: somente vendas pagas com itens ainda a entregar. */
function receipt_lookup(PDO $db,array $u,mixed $raw):array{
    $st=delivery_station($u);
    if(!is_string($raw))fail('Código inválido.');
    $token=strtoupper(preg_replace('/[^a-fA-F0-9]/','',$raw));
    if(strlen($token)!==16)fail('Informe o código completo do comprovante.');
    $s=one($db,"SELECT s.id,s.station_id FROM pb_sales s WHERE s.token=?".($st!==null?' AND s.station_id=?':'')." AND s.status='PAGA' AND EXISTS (SELECT 1 FROM pb_sale_items i WHERE i.sale_id=s.id AND i.qty>i.delivered)",$st!==null?[$token,$st]:[$token]);
    if(!$s)fail('Nenhum comprovante pendente encontrado.');
    can_deliver($u,$s);
    $sale=sale($db,(int)$s['id']);
    if($sale['status']!=='PAGA'||!array_filter($sale['items'],fn($i)=>(int)$i['qty']>(int)$i['delivered']))fail('Nenhum comprovante pendente encontrado.');
    return $sale;
}
