<?php
// Verifica o escopo e o limite da listagem dos caixas com PDO simulado.
require __DIR__.'/../app/core.php';
require __DIR__.'/../app/read.php';
class CashSnapshotPDO extends PDO {
 public array $calls=[],$pendingCalls=[];public bool $tx=false;
 public function __construct(){}
 public function prepare(string $query,array $options=[]):PDOStatement|false{return new CashSnapshotStmt($this,$query);}
 public function beginTransaction():bool{return $this->tx=true;}
 public function commit():bool{$this->tx=false;return true;}
 public function rollBack():bool{$this->tx=false;return true;}
 public function inTransaction():bool{return $this->tx;}
}
class CashSnapshotStmt extends PDOStatement {
 private array $out=[];
 public function __construct(private CashSnapshotPDO $db,private string $sql){}
 public function execute(?array $params=null):bool{
 $p=$params??[];$s=$this->sql;$this->out=[];
 if(str_starts_with($s,'SELECT revision FROM pb_guard'))$this->out=[['revision'=>1]];
 elseif(str_starts_with($s,'SELECT shift_id FROM pb_offline_stock')){$ex=new PDOException('Tabela não instalada');$ex->errorInfo=['42S02',1146,'missing'];throw $ex;}
 elseif(str_starts_with($s,'SELECT tables_enabled'))$this->out=[['tables_enabled'=>0,'menu_enabled'=>0]];
 elseif(str_starts_with($s,'SELECT COUNT(DISTINCT s.id)')){$this->db->pendingCalls[]=[$s,$p];$this->out=[['n'=>0]];}
 elseif(str_contains($s,'FROM pb_sales s JOIN pb_users u')){
 if(!str_contains($s,'WHERE s.station_id=? ORDER BY s.id DESC LIMIT 100')||count($p)!==1||!in_array((int)$p[0],[1,2],true))throw new RuntimeException('Consulta de vendas sem escopo.');
 $st=(int)$p[0];$this->db->calls[]=$st;
 for($i=100;$i>=1;$i--)$this->out[]=['id'=>2*$i+$st-1,'station_id'=>$st];
 }elseif(!str_contains($s,'FROM pb_products')&&!str_contains($s,'FROM pb_shifts')&&!str_contains($s,'FROM pb_users u LEFT JOIN'))throw new RuntimeException('SQL inesperado.');
 return true;
 }
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->out;}
}
$checks=0;function ck(bool $v,string $m):void{global $checks;if(!$v)throw new RuntimeException($m);$checks++;echo "OK: $m\n";}
foreach(['SUPORTE','ADMIN','CAIXA','CAIXA','ESTOQUE','ENTREGA'] as $i=>$role){$db=new CashSnapshotPDO;$st=$role==='CAIXA'?$i-1:null;$r=snapshot($db,['id'=>1,'role'=>$role,'station_id'=>$st]);$expected=in_array($role,['SUPORTE','ADMIN'],true)?[1,2]:($role==='CAIXA'?[$st]:[]);ck($db->calls===$expected,"escopo $role ".($st??''));ck(count($r['sales'])===100*count($expected),'limite por caixa');if($role==='CAIXA')ck(count($db->pendingCalls)===1&&str_contains($db->pendingCalls[0][0],'AND s.station_id=?')&&$db->pendingCalls[0][1]===[$st],'pendências restritas ao caixa '.$st);elseif($role==='ESTOQUE')ck(!$db->pendingCalls,'estoquista sem acesso às pendências');else ck(count($db->pendingCalls)===1&&$db->pendingCalls[0][1]===[],'pendências de ambos para '.$role);$ids=array_column($r['sales'],'id');$sorted=$ids;rsort($sorted,SORT_NUMERIC);ck($ids===$sorted&&!$db->inTransaction(),'ordenação e transação concluída');}
echo "$checks verificações do escopo de vendas recentes com PDO simulado.\n";
