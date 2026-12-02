<?php
/** Run only against a separate test database. All writes are rolled back. */
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../app/modules.php';
require_once __DIR__.'/../app/auth.php';
if(env_value('APP_ENV','teste')!=='teste'){fwrite(STDERR,"Use apenas o banco de testes.\n");exit(1);}
$pdo=null;
function verify_equal(mixed $expected,mixed $actual,string $label): void {
 if((string)$expected!==(string)$actual)throw new RuntimeException('Divergência: '.$label);
}
try{
 $pdo=db();$u=$pdo->query("SELECT id,name,role FROM users WHERE role='suporte' AND active=1 LIMIT 1")->fetch();if(!$u)throw new RuntimeException('Cadastre primeiro o suporte.');
 $pdo->beginTransaction();$tag='QA-'.bin2hex(random_bytes(6));$org=$tag.' Secretaria';$ctx=['role'=>'suporte','org'=>$org,'readonly'=>false];$count=0;
 foreach(module_tables() as $m){
  $p=schema()['PAGES'][$m];$data=['notes'=>$tag.' observações'];
  foreach($p['columns'] as $col){$k=$col['key'];if($k==='id')continue;$data[$k]=match($col['type']){'org'=>$org,'email'=>strtolower($tag).'@exemplo.invalid','date'=>'2026-12-02','money'=>'1234.56','number'=>3,'select'=>$k==='status'?$p['statuses'][0]:$col['options'][0],'text'=>($m==='secretarias'&&$k==='name')?$org:$tag.' '.$k,default=>$tag};}
  if($m==='achados')for($i=0;$i<4;$i++)$data['ach'.$i]=$tag.' ach'.$i;
  $v=validated($m,$data,$ctx);$code=$tag.'-'.$m;$pdo->prepare('INSERT INTO records(module,code,payload,created_by,updated_by) VALUES(?,?,?,?,?)')->execute([$m,$code,'{}',$u['id'],$u['id']]);$id=(int)$pdo->lastInsertId();history($v,$u,'Teste de persistência');persist_record($m,$id,$v,$u);
  $st=$pdo->prepare('SELECT * FROM records WHERE id=?');$st->execute([$id]);$reg=$st->fetch();$read=decode_record($reg);foreach(form_columns($m) as $col){$k=$col['key'];verify_equal($v[$k]??'',$read[$k]??'',$m.'.'.$k);}
  $v['notes']=$tag.' edição';persist_record($m,$id,$v,$u);verify_equal($v['notes'],decode_record($reg)['notes'],$m.' edição');
  if(!empty($p['check'])){$item=checklist_items()[0]['id']??null;if($item===null)throw new RuntimeException('Sem itens de checklist.');$pdo->prepare('INSERT INTO checklist_responses(record_id,item_id,answer,actor_id) VALUES(?,?,?,?)')->execute([$id,$item,'Conforme',$u['id']]);verify_equal('Conforme',decode_record($reg)['checks'][$item]??null,$m.' checklist');}
  $count++;echo "OK $m\n";
 }
 $data=['name'=>$tag.' Usuário','email'=>strtolower($tag).'@exemplo.invalid','role'=>'Secretaria','org'=>$org,'status'=>'Ativo','notes'=>$tag.' notas'];$code=save_user($u,['password'=>'QA#Senha123456','id'=>''],validated('usuarios',$data,$ctx));$id=(int)substr($code,4);$st=$pdo->prepare('SELECT notes,password_hash FROM users WHERE id=?');$st->execute([$id]);$row=$st->fetch();verify_equal($data['notes'],$row['notes'],'usuarios.notes');if(!password_verify('QA#Senha123456',$row['password_hash']))throw new RuntimeException('Hash inválido');
 $pdo->rollBack();echo "OK: $count tabelas de módulos, usuários, campos, edição e checklists. Transação revertida.\n";
}catch(Throwable $e){if($pdo&&$pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,'Falha: '.$e->getMessage()."\n");exit(1);}
