<?php
require __DIR__.'/../app/core.php';
require __DIR__.'/../app/read.php';
class OfflineTestPDO extends PDO {
 public bool $tx=false,$guard=true,$active=false,$opened=false,$existing=false;public int $revision=0,$audit=0,$shiftId=10;public array $u=['id'=>7,'name'=>'Caixa','email'=>'test','role'=>'ADMIN','station_id'=>null,'must_change'=>0];
 public function __construct(){} public function prepare(string $query,array $options=[]):PDOStatement|false{return new OfflineTestStmt($this,$query);}public function beginTransaction():bool{return $this->tx=true;}public function inTransaction():bool{return $this->tx;}public function commit():bool{$this->tx=false;return true;}public function rollBack():bool{$this->tx=false;return true;}
}
class OfflineTestStmt extends PDOStatement {
 private array $result=[];public function __construct(private OfflineTestPDO $db,private string $sql){}public function execute(?array $params=null):bool{$d=$this->db;$s=$this->sql;$this->result=[];
 if(str_starts_with($s,'SELECT revision FROM pb_guard'))$this->result=$d->guard?[['revision'=>$d->revision]]:[];
 elseif(str_starts_with($s,'SELECT id,name,email,role,station_id,must_change FROM pb_users'))$this->result=[$d->u];
 elseif(str_starts_with($s,'SELECT id FROM pb_shifts'))$this->result=$d->opened?[['id'=>$d->shiftId]]:[];
 elseif(str_starts_with($s,'SELECT id FROM pb_products WHERE active=1'))$this->result=$d->active?[['id'=>3]]:[];
 elseif(str_starts_with($s,'INSERT INTO pb_shifts'))$d->opened=true;
 elseif(str_starts_with($s,'INSERT INTO pb_audit'))$d->audit++;
 elseif(str_starts_with($s,'UPDATE pb_guard'))$d->revision++;
 elseif(str_starts_with($s,'SELECT id FROM pb_table_orders')){}
 elseif(str_starts_with($s,'SELECT id,station_id,user_id FROM pb_sales'))$this->result=$d->existing?[['id'=>9,'station_id'=>1,'user_id'=>7]]:[];
 elseif(str_starts_with($s,'SELECT * FROM pb_shifts'))$this->result=$d->opened?[['id'=>$d->shiftId]]:[];
 elseif(str_starts_with($s,'SELECT s.*,u.name operator'))$this->result=[['id'=>9,'status'=>'PAGA']];
 elseif(str_starts_with($s,'SELECT table_name,id order_id')||str_starts_with($s,'SELECT id,product_id,product_name')){}
 else throw new RuntimeException('SQL inesperado: '.$s);return true;}
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->result;}
}
function ck(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);echo "OK: $m\n";}
foreach([1,2] as $st){$db=new OfflineTestPDO;try{action($db,$db->u,'open',['station'=>$st,'amount'=>0]);throw new RuntimeException('Abriu sem produto');}catch(Rule $e){ck($e->reference==='PB-CX-001'&&!$db->opened&&!$db->tx&&$db->audit===0,'bloqueio sem produto ativo caixa '.$st);}$db->active=true;action($db,$db->u,'open',['station'=>$st,'amount'=>0]);ck($db->opened&&$db->audit===1&&$db->revision===1,'abre com produto ativo caixa '.$st);}
$db=new OfflineTestPDO;$db->guard=false;try{snapshot($db,$db->u);throw new RuntimeException('Sem guard');}catch(Rule $e){ck($e->reference==='PB-BD-001'&&!$db->tx,'snapshot sem registro de controle');}
$db=new OfflineTestPDO;$db->opened=true;$data=['station'=>1,'offline_shift'=>9,'request'=>'12345678-1234-1234-1234-123456789abc'];try{action($db,$db->u,'sell',$data);throw new RuntimeException('Turno indevido');}catch(Rule $e){ck($e->reference==='PB-OFF-003'&&!$db->tx&&$db->audit===0,'pedido offline em turno diferente bloqueado');}$db->existing=true;$r=action($db,$db->u,'sell',$data);ck($r['sale']['id']===9,'reenvio recupera venda já registrada mesmo após troca de turno');
