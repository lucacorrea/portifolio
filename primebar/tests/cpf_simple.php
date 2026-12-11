<?php
// Executar com funções Sodium desabilitadas: nenhuma conexão com MySQL real.
require __DIR__.'/../app/core.php';
class CpfTestConnection extends PDO {
 public array $ids=[]; public array $users=[]; private bool $tx=false;
 public function __construct(){foreach([1,2] as $id)$this->users[$id]=['id'=>$id,'email'=>"u$id@example.com",'active'=>1,'password_hash'=>strong_hash('SenhaTeste!123')];}
 public function prepare(string $query,array $options=[]):PDOStatement|false{return new CpfTestStatement($this,$query);}
 public function beginTransaction():bool{return $this->tx=true;}
 public function commit():bool{$this->tx=false;return true;}
 public function rollBack():bool{$this->tx=false;return true;}
 public function inTransaction():bool{return $this->tx;}
}
class CpfTestStatement extends PDOStatement {
 private array $out=[];
 public function __construct(private CpfTestConnection $db,private string $sql){}
 public function execute(?array $params=null):bool{
  $p=$params??[];$s=$this->sql;$this->out=[];
  if(str_starts_with($s,'SELECT user_id FROM pb_user_identity')){foreach($this->db->ids as $r)if(in_array($r['cpf_index'],$p,true))$this->out[]=$r;}
  elseif(str_starts_with($s,'DELETE FROM pb_user_identity'))unset($this->db->ids[$p[0]]);
  elseif(str_starts_with($s,'INSERT INTO pb_user_identity'))$this->db->ids[$p[0]]=['user_id'=>$p[0],'cpf_index'=>$p[1],'cpf_encrypted'=>$p[2]];
  elseif(str_starts_with($s,'SELECT * FROM pb_login_limits'))$this->out=[['started'=>time(),'attempts'=>0]];
  elseif(str_contains($s,'JOIN pb_user_identity')){foreach($this->db->ids as $r)if(in_array($r['cpf_index'],array_slice($p,0,2),true))$this->out[]=$this->db->users[$r['user_id']];}
  elseif(str_starts_with($s,'SELECT * FROM pb_users WHERE email')){foreach($this->db->users as $u)if($u['email']===$p[0])$this->out[]=$u;}
  elseif(str_contains($s,'pb_login_limits')||str_starts_with($s,'UPDATE pb_users')){}
  else throw new RuntimeException('SQL inesperado: '.$s);
  return true;
 }
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->out;}
}
$n=0;function test(bool $v,string $m){global $n;if(!$v)throw new RuntimeException($m);$n++;echo "OK: $m\n";}
$db=new CpfTestConnection();
test(!function_exists('sodium_crypto_secretbox'),'Sodium desativado no teste');
save_cpf($db,1,'123.456.789-00');test($db->ids[1]['cpf_encrypted']==='12345678900','CPF gravado sem máscara');
test(login($db,'12345678900','SenhaTeste!123')['id']===1,'login por CPF sem pontuação');
test(login($db,'123.456.789-00','SenhaTeste!123')['id']===1,'login por CPF com pontuação');
test(login($db,'12345678900','errada')===null,'senha ainda obrigatória');
test(login($db,'u1@example.com','SenhaTeste!123')['id']===1,'login por email preservado');
try{save_cpf($db,2,'12345678900');throw new RuntimeException('duplicado aceito');}catch(Rule $e){test($e->getMessage()==='CPF já cadastrado.','CPF duplicado bloqueado');}
try{save_cpf($db,2,'123');throw new RuntimeException('incompleto aceito');}catch(Rule $e){test($e->getMessage()==='Informe os 11 números do CPF.','CPF incompleto bloqueado');}
save_cpf($db,2,'11111111111');test(login($db,'11111111111','SenhaTeste!123')['id']===2,'sequência repetida aceita');
echo "$n verificações CPF sem Sodium (PDO simulado).\n";
