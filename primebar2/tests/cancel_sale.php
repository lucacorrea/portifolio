<?php
// Tests the real cancellation action using a PDO double. Never connects to MySQL.
require __DIR__.'/../app/core.php';
class CancelTestPDO extends PDO {
 public array $user=['id'=>7,'role'=>'CAIXA','station_id'=>1,'must_change'=>0];
 public array $record=['id'=>22,'station_id'=>1,'shift_id'=>3,'status'=>'PAGA','method'=>'PIX','total_cents'=>500,'cancel_reason'=>null];
 public array $shift=['id'=>3,'closed_at'=>null,'opening_cents'=>1000];
 public array $items=[['id'=>9,'product_id'=>1,'product_name'=>'Água','qty'=>2,'unit_cents'=>250,'delivered'=>0]];
 public int $stock=10,$auditCount=0,$revision=1,$moves=0,$cash=500,$withdrawal=0; private ?array $before=null;
 public function __construct(){}
 public function prepare(string $query,array $options=[]):PDOStatement|false{return new CancelTestStmt($this,$query);}
 public function beginTransaction():bool{$this->before=[$this->record,$this->stock,$this->auditCount,$this->revision,$this->moves];return true;}
 public function inTransaction():bool{return $this->before!==null;}
 public function commit():bool{$this->before=null;return true;}
 public function rollBack():bool{[$this->record,$this->stock,$this->auditCount,$this->revision,$this->moves]=$this->before;$this->before=null;return true;}
}
class CancelTestStmt extends PDOStatement {
 private array $out=[];
 public function __construct(private CancelTestPDO $db,private string $sql){}
 public function execute(?array $params=null):bool{$p=$params??[];$s=$this->sql;$d=$this->db;$this->out=[];
  if(str_starts_with($s,'SELECT revision FROM pb_guard'))$this->out=[['revision'=>$d->revision]];
  elseif(str_starts_with($s,'SELECT id,name,email,role,station_id,must_change FROM pb_users'))$this->out=[$d->user];
  elseif(str_starts_with($s,'SELECT s.*,u.name operator,st.name station'))$this->out=[$d->record+['shift_closed_at'=>$d->shift['closed_at']]];
  elseif(str_starts_with($s,'SELECT table_name,id order_id'))$this->out=[];
  elseif(str_starts_with($s,'SELECT id,product_id,product_name,qty,unit_cents,delivered'))$this->out=$d->items;
  elseif(str_starts_with($s,'SELECT * FROM pb_shifts'))$this->out=[$d->shift];
  elseif(str_starts_with($s,'SELECT COALESCE(SUM(total_cents)'))$this->out=[['dinheiro'=>$d->cash]];
  elseif(str_starts_with($s,"SELECT COALESCE(SUM(CASE WHEN kind='SUPRIMENTO'"))$this->out=[['supply'=>0,'withdrawal'=>$d->withdrawal]];
  elseif(str_starts_with($s,'SELECT * FROM pb_products'))$this->out=[['id'=>1,'name'=>'Água','stock'=>$d->stock]];
  elseif(str_starts_with($s,'UPDATE pb_products SET stock='))$d->stock=$p[0];
  elseif(str_starts_with($s,'INSERT INTO pb_stock_moves')){if($p[3]!=='ESTORNO')throw new RuntimeException('Tipo de movimento');$d->moves++;}
  elseif(str_starts_with($s,"UPDATE pb_sales SET status='CANCELADA'")){$d->record['status']='CANCELADA';$d->record['cancelled_by']=$p[0];$d->record['cancel_reason']=$p[1];}
  elseif(str_starts_with($s,'INSERT INTO pb_audit'))$d->auditCount++;
  elseif(str_starts_with($s,'UPDATE pb_guard'))$d->revision++;
  else throw new RuntimeException('SQL inesperado: '.$s);return true;
 }
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->out;}
}
$count=0;function ck(bool $ok,string $msg):void{global $count;if(!$ok)throw new RuntimeException($msg);$count++;echo "OK: $msg\n";}
function cancel(CancelTestPDO $db,string $reason='Desistência'):array{return action($db,$db->user,'cancel',['id'=>22,'reason'=>$reason]);}
function denied(CancelTestPDO $db,string $msg,string $reason='Desistência'):void{try{cancel($db,$reason);throw new RuntimeException('Cancelamento indevido: '.$msg);}catch(Rule $e){ck(str_contains($e->getMessage(),$msg),'bloqueio: '.$msg);ck($db->stock===10&&$db->auditCount===0&&$db->moves===0&&!$db->inTransaction(),'sem efeito parcial');}}
foreach([1,2] as $station){$db=new CancelTestPDO;$db->user['station_id']=$station;$db->record['station_id']=$station;$result=cancel($db);ck($result['sale']['status']==='CANCELADA','cancelamento caixa '.$station);ck($db->stock===12&&$db->moves===1&&$db->auditCount===1&&$db->revision===2&&$db->record['cancelled_by']===7&&$db->record['cancel_reason']==='Desistência','estorno, motivo e auditoria');try{cancel($db);throw new RuntimeException('Duplicado');}catch(Rule $e){ck($db->stock===12&&$db->moves===1,'sem estorno repetido');}}
$db=new CancelTestPDO;$db->user['station_id']=2;denied($db,'Venda de outro caixa');
$db=new CancelTestPDO;$db->user['role']='ENTREGA';denied($db,'Acesso não autorizado');
$db=new CancelTestPDO;$db->items[0]['delivered']=1;denied($db,'Venda com retirada');
$db=new CancelTestPDO;$db->shift['closed_at']='2026-12-10 23:00:00';denied($db,'Caixa de origem encerrado');
$db=new CancelTestPDO;$db->record['method']='DINHEIRO';$db->withdrawal=1400;denied($db,'Saldo em dinheiro insuficiente');
$db=new CancelTestPDO;denied($db,'Preencha o texto','');
foreach(['SUPORTE','ADMIN'] as $role){$db=new CancelTestPDO;$db->user['role']=$role;$db->user['station_id']=null;ck(cancel($db)['sale']['status']==='CANCELADA',$role.' pode cancelar');}
echo "$count verificações de cancelamento com PDO simulado.\n";
