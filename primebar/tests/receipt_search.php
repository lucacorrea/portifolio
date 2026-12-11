<?php
declare(strict_types=1);
require __DIR__.'/../app/core.php';
require __DIR__.'/../app/read.php';
class ReceiptSearchPDO extends PDO {
    public array $queries=[];
    public array $result=[];
    public function __construct() {}
    public function prepare(string $query,array $options=[]): PDOStatement|false {return new ReceiptSearchStatement($this,$query);}
}
class ReceiptSearchStatement extends PDOStatement {
    public function __construct(private ReceiptSearchPDO $db,private string $sql) {}
    public function execute(?array $params=null):bool {$this->db->queries[]=[$this->sql,$params];return true;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array {return $this->db->result;}
}
$count=0;
function check(bool $condition,string $label):void {global $count;if(!$condition)throw new RuntimeException($label);$count++;echo "OK: $label\n";}
$db=new ReceiptSearchPDO;
$u=['role'=>'ENTREGA'];
$db->result=array_fill(0,16,['id'=>22,'token'=>'AABBCCDDEEFF1122','station_id'=>1,'status'=>'PAGA','pending'=>1]);
$r=receipt_search($db,$u,'#22');
check(count($r['matches'])===15&&$r['more'],'limite de resultados e indicação de mais correspondências');
check($db->queries[0][1]===['22%','','22']&&!str_contains($db->queries[0][0],'s.token LIKE'),'busca explícita por venda sem correspondência de token');
receipt_search($db,$u,'ccd');
check($db->queries[1][1]===['%CCD%','CCD',''],'trecho de token e normalização maiúscula');
receipt_search($db,['role'=>'SUPORTE'],'22');
check($db->queries[2][1]===['22%','%22%','22','22'],'número parcial em venda ou token');
receipt_search($db,['role'=>'ADMIN'],'aa-bb cc');
check($db->queries[3][1]===['%AABBCC%','AABBCC',''],'token com espaços e traços');
foreach([['role'=>'ESTOQUE'],['role'=>'CAIXA','station_id'=>null]] as $denied){try{receipt_search($db,$denied,'22');throw new RuntimeException('permissão não validada');}catch(Rule $e){check(true,'perfil sem autorização ou caixa inválido bloqueado');}}
foreach(['%','a\' OR 1=1','#ABC',str_repeat('A',41),['22']] as $bad){try{receipt_search($db,$u,$bad);throw new RuntimeException('entrada aceita');}catch(Rule $e){check(true,'entrada inválida rejeitada');}}
$previous=count($db->queries);check(receipt_search($db,$u,'')['matches']===[]&&count($db->queries)===$previous,'consulta vazia não acessa banco');
check(count($db->queries)===4,'entradas rejeitadas não executaram SQL');
foreach($db->queries as [$sql,$args])check(str_contains($sql,"s.status='PAGA' AND EXISTS (SELECT 1 FROM pb_sale_items i WHERE i.sale_id=s.id AND i.qty>i.delivered)"),'pesquisa filtra vendas pagas com saldo a entregar');
foreach([1,2] as $st){
 $operator=['role'=>'CAIXA','station_id'=>$st];receipt_search($db,$operator,'22');[$sql,$args]=end($db->queries);
 check(str_contains($sql,'WHERE (CAST(s.id AS CHAR) LIKE ? OR s.token LIKE ?) AND s.station_id=?')&&$args===['22%','%22%',$st,'22','22'],'pesquisa restrita ao caixa '.$st);
 can_deliver($operator,['station_id'=>$st]);check(true,'retirada própria autorizada');
 try{can_deliver($operator,['station_id'=>3-$st]);throw new RuntimeException('escopo ignorado');}catch(Rule $e){check($e->getMessage()==='Comprovante de outro caixa.','retirada de outro caixa bloqueada');}
 $db->result=[];try{receipt_lookup($db,$operator,'AABBCCDDEEFF1122');throw new RuntimeException('consulta deveria falhar');}catch(Rule $e){[$sql,$args]=end($db->queries);check(str_contains($sql,'WHERE s.token=? AND s.station_id=?')&&str_contains($sql,"s.status='PAGA' AND EXISTS")&&str_contains($sql,'i.qty>i.delivered')&&$args===['AABBCCDDEEFF1122',$st]&&$e->getMessage()==='Nenhum comprovante pendente encontrado.','consulta direta restrita ao caixa '.$st);}
}
foreach(['SUPORTE','ADMIN','ENTREGA'] as $role){check(delivery_station(['role'=>$role])===null,'acesso a ambos os caixas: '.$role);}

echo "$count verificações de consulta (PDO simulado).\n";
