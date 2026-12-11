<?php
require __DIR__.'/../app/core.php';
class ReservePDO extends PDO {public array $r=[]; public int $stock=12;public function __construct(){} public function prepare(string $q,array $o=[]):PDOStatement|false{return new ReserveStmt($this,$q);}}
class ReserveStmt extends PDOStatement{private array $rows=[];public function __construct(private ReservePDO $db,private string $q){} public function execute(?array $p=null):bool{$p=$p??[];$d=$this->db;$q=$this->q;$this->rows=[];
if(str_starts_with($q,'SELECT * FROM pb_shifts'))$this->rows=[['id'=>10+(int)$p[0]]];
elseif(str_starts_with($q,'SELECT shift_id FROM pb_offline_stock')){}
elseif(str_starts_with($q,'SELECT * FROM pb_products'))$this->rows=[['id'=>1,'name'=>'Bebida','stock'=>$d->stock,'price_cents'=>500,'cost_cents'=>200]];
elseif(str_starts_with($q,'SELECT COALESCE(SUM(remaining)'))$this->rows=[['n'=>array_sum(array_column($d->r,'remaining'))]];
elseif(str_starts_with($q,'INSERT INTO pb_offline_stock')){$d->r[$p[0]]=['shift_id'=>$p[0],'product_id'=>$p[1],'user_id'=>$p[2],'device'=>$p[3],'remaining'=>$p[4],'price_cents'=>$p[5],'cost_cents'=>$p[6],'product_name'=>$p[7]];}
elseif(str_starts_with($q,'SELECT r.product_id')){if(isset($d->r[$p[0]])){$r=$d->r[$p[0]];$this->rows=[['id'=>$r['product_id'],'stock'=>$r['remaining'],'price'=>$r['price_cents']]];}}
elseif(str_starts_with($q,'SELECT * FROM pb_offline_stock WHERE shift_id=? AND product_id')){$r=$d->r[$p[0]]??null;if($r&&$r['product_id']===$p[1]&&$r['user_id']===$p[2]&&$r['device']===$p[3])$this->rows=[$r];}
elseif(str_starts_with($q,'SELECT * FROM pb_offline_stock WHERE shift_id')||str_starts_with($q,'SELECT user_id,device')){if(isset($d->r[$p[0]]))$this->rows=[$d->r[$p[0]]];}
elseif(str_starts_with($q,'UPDATE pb_offline_stock'))$d->r[$p[1]]['remaining']-=$p[0];
elseif(str_starts_with($q,'DELETE FROM pb_offline_stock'))unset($d->r[$p[0]]);
else throw new RuntimeException('SQL inesperado: '.$q);return true;}
public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->rows;}}
function ck(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);echo "OK: $m\n";}
function reject(callable $f,string $code):void{try{$f();}catch(Rule $e){ck($e->reference===$code,$code);return;}throw new RuntimeException('Não rejeitou '.$code);}
$db=new ReservePDO;$u=['id'=>7,'name'=>'Bar','role'=>'CAIXA','station_id'=>1];$v=['id'=>8,'name'=>'Boate','role'=>'CAIXA','station_id'=>2];$a='11111111-1111-4111-8111-111111111111';$b='22222222-2222-4222-8222-222222222222';
$one=bo_prepare($db,$u,['station'=>1,'device'=>$a]);ck($one['reservation']['products'][0]['stock']===4,'reserva Bar');$two=bo_prepare($db,$v,['station'=>2,'device'=>$b]);ck($two['reservation']['products'][0]['stock']===2,'reserva Boate usa apenas saldo livre');ck(bo_reserved($db,1)===6,'reserva total');reject(fn()=>bo_prepare($db,$u,['station'=>1,'device'=>$b]),'PB-OFF-011');reject(fn()=>bo_take($db,$u,11,['offline_device'=>$a],1,5),'PB-OFF-013');reject(fn()=>bo_take($db,$u,11,['offline_device'=>$b],1,1),'PB-OFF-013');bo_take($db,$u,11,['offline_device'=>$a],1,2);ck(bo_reserved($db,1)===4,'consumo da reserva');reject(fn()=>bo_release($db,$u,11,$b),'PB-OFF-012');bo_release($db,$u,11,$a);ck(bo_reserved($db,1)===2,'libera só reserva do turno original');ck(bo_token($a)==='1111111111114111','token determinístico');reject(fn()=>bo_token(str_repeat('-',36)),'PB-OFF-017');
