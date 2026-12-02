<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
function schema(): array {static $s;return $s??=json_decode(file_get_contents(APP_ROOT.'/config/modules.json'),true,512,JSON_THROW_ON_ERROR);}
/** O perfil autenticado define autoridade; a troca de ambiente define apenas a apresentação. */
function is_support(array $c): bool {return ($c['actor_role']??$c['role'])==='suporte';}
function is_sector(array $c): bool {return !is_support($c)&&$c['role']==='secretaria';}
function context(array $u): array {
 $role=$u['role'];$org=$u['org'];
 if($role==='suporte'&&isset($_SESSION['view_role'])&&isset(schema()['ROLES'][$_SESSION['view_role']])){$role=$_SESSION['view_role'];$org=$_SESSION['view_org']??'';}
 return ['role'=>$role,'org'=>$org,'readonly'=>false,'actor_role'=>$u['role']];
}
function allowed(array $c,string $m): bool {
 if($m==='ajuda')return true;
 foreach((is_support($c)?schema()['NAV']:[$c['role']=>schema()['NAV'][$c['role']]??[]]) as $groups)
  foreach($groups as $group)if(in_array($m,$group[1],true))return true;
 return false;
}
function disabled_modules(): array {$st=db()->query("SELECT name FROM settings WHERE name LIKE 'mod-%' AND value='0'");return array_map(fn($r)=>substr($r['name'],4),$st->fetchAll());}
function may_read(array $c,string $m): bool {return allowed($c,$m)&&(is_support($c)||!in_array($m,disabled_modules(),true));}
/** Acesso integral aos procedimentos existentes, sem liberar alteração de logs ou registros protegidos. */
function write_policy(array $c,string $m,string $op='save'): bool {
 if(!in_array($op,['save','transition','check'],true)||($c['readonly']&&!is_support($c))||!isset(schema()['PAGES'][$m])||!empty(schema()['PAGES'][$m]['readonly'])||$m==='perfis')return false;
 $p=schema()['PAGES'][$m];
 if($op==='transition'&&empty($p['workflow']))return false;
 if($op==='check'&&empty($p['check']))return false;
 if(is_support($c))return true;
 if($c['role']==='cgm')return $m!=='secretarias';
 if($c['role']!=='secretaria')return false;
 return in_array($m,$op==='transition'?['processos','notificacoes','recomendacoes','planosacao']:($op==='save'?['processos','documentos','prestacao']:[]),true);
}
function may_write(array $c,string $m,string $op='save'): bool {return write_policy($c,$m,$op)&&may_read($c,$m);}
function form_permissions(array $c,array $disabled): array {
 $result=[];foreach(schema()['PAGES'] as $m=>$p){$visible=allowed($c,$m)&&(is_support($c)||!in_array($m,$disabled,true));foreach(['save','transition','check'] as $op)$result[$m][$op]=$visible&&write_policy($c,$m,$op);}return $result;
}
/** The registry owns IDs, audit links and optimistic versioning. Current form values live in typed module tables. */
function module_tables(): array {return array_values(array_diff(array_keys(schema()['PAGES']),['usuarios','perfis','logs']));}
function module_table(string $m): string {if(!in_array($m,module_tables(),true))throw new HttpError('Módulo inválido.');return 'cgm_'.$m;}
function form_columns(string $m): array {$cols=array_values(array_filter(schema()['PAGES'][$m]['columns'],fn($c)=>$c['key']!=='id'));$cols[]=['key'=>'notes','type'=>'long'];if($m==='achados')for($i=0;$i<4;$i++)$cols[]=['key'=>'ach'.$i,'type'=>'long'];return $cols;}
function checklist_items(): array {return db()->query('SELECT id,label FROM checklist_items ORDER BY id')->fetchAll();}
function decode_record(array $r): array {
 $table=module_table($r['module']);$st=db()->prepare("SELECT * FROM `$table` WHERE record_id=?");$st->execute([$r['id']]);$d=$st->fetch();if(!$d)throw new RuntimeException('Registro sem tabela de formulário: '.$r['module'].' / '.$r['code']);
 $v=['id'=>$r['code'],'_version'=>(int)$r['version'],'created_at'=>$r['created_at']];foreach(form_columns($r['module']) as $c){$k=$c['key'];$value=$d[$k]??'';$v[$k]=$value===''?'':($c['type']==='number'?(int)$value:($c['type']==='money'?(float)$value:$value));}
 // Legacy payload is retained untouched for historical evidence only; new records use {}.
 $legacy=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);$v['history']=is_array($legacy['history']??null)?$legacy['history']:[];
 $st=db()->prepare('SELECT action,actor_name,occurred_at FROM record_history WHERE record_id=? ORDER BY id');$st->execute([$r['id']]);foreach($st->fetchAll() as $h)$v['history'][]=['action'=>$h['action'],'when'=>date('d/m/Y H:i:s',strtotime($h['occurred_at'])).' • '.$h['actor_name']];
 if(!empty(schema()['PAGES'][$r['module']]['check'])){$v['checks']=is_array($legacy['checks']??null)?$legacy['checks']:[];$st=db()->prepare('SELECT item_id,answer FROM checklist_responses WHERE record_id=?');$st->execute([$r['id']]);foreach($st->fetchAll() as $ck)$v['checks'][(int)$ck['item_id']]=$ck['answer'];}
 return $v;
}
function persist_record(string $m,int $id,array $v,array $u): void {
 $table=module_table($m);$cols=form_columns($m);$names=array_column($cols,'key');$keys=array_map(fn($k)=>'`'.$k.'`',$names);$vals=[];
 foreach($cols as $c){$k=$c['key'];$value=$v[$k]??'';$vals[]=($value===''&&in_array($c['type'],['money','number','date'],true)&&!($m==='backups'&&$k==='date'))?null:$value;}
 $st=db()->prepare("SELECT record_id FROM `$table` WHERE record_id=?");$st->execute([$id]);
 if($st->fetchColumn()!==false){$updates=implode(',',array_map(fn($k)=>"$k=?",$keys));db()->prepare("UPDATE `$table` SET $updates WHERE record_id=?")->execute(array_merge($vals,[$id]));}
 else { $sql="INSERT INTO `$table` (`record_id`,".implode(',',$keys).') VALUES ('.implode(',',array_fill(0,count($keys)+1,'?')).')';db()->prepare($sql)->execute(array_merge([$id],$vals)); }
 foreach($v['_new_history']??[] as $action)db()->prepare('INSERT INTO record_history(record_id,actor_id,action,actor_name) VALUES(?,?,?,?)')->execute([$id,$u['id'],$action,$u['name']]);
}
function orgs(): array {return db()->query("SELECT d.name FROM cgm_secretarias d JOIN records r ON r.id=d.record_id WHERE r.module='secretarias' AND r.deleted_at IS NULL AND d.status='Ativo' ORDER BY d.name")->fetchAll(PDO::FETCH_COLUMN);}
function row_visible(array $c,array $r): bool {return !is_sector($c)||(isset($r['org'])&&$r['org']===$c['org']);}
function load_record(array $c,string $m,string $code,bool $lock=false): array {
 if(!may_read($c,$m))throw new HttpError('Acesso não autorizado.',403);
 $st=db()->prepare('SELECT * FROM records WHERE module=? AND code=? AND deleted_at IS NULL'.($lock?' FOR UPDATE':''));$st->execute([$m,$code]);$r=$st->fetch();if(!$r||!row_visible($c,decode_record($r)))throw new HttpError('Registro não encontrado.',404);return $r;
}
function record_attachments(int $id): array {$st=db()->prepare('SELECT id,filename FROM attachments WHERE record_id=? ORDER BY id');$st->execute([$id]);return $st->fetchAll();}
function with_attachments(array $r,?array $v=null): array {$v=$v??decode_record($r);$v['files']=record_attachments((int)$r['id']);$v['attachments']=array_column($v['files'],'filename');return $v;}
function user_rows(): array {$roles=schema()['ROLES'];return array_map(fn($u)=>['id'=>'USR-'.$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$roles[$u['role']]['name'],'org'=>$u['org'],'status'=>$u['active']?'Ativo':'Inativo','notes'=>$u['notes']??'','_version'=>0],db()->query('SELECT id,name,email,role,org,active,notes FROM users ORDER BY id DESC')->fetchAll());}
function log_rows(): array {return array_map(fn($r)=>['id'=>'LOG-'.$r['id'],'person'=>$r['name']??'Sistema','action'=>$r['event'],'module'=>$r['module']??'Autenticação','date'=>$r['created_at'],'status'=>'Registrado'],db()->query('SELECT a.*,u.name FROM audit_logs a LEFT JOIN users u ON a.actor_id=u.id ORDER BY a.id DESC LIMIT 500')->fetchAll());}
function preferences(array $u): array {$st=db()->prepare('SELECT alerts,compact,hints FROM user_preferences WHERE user_id=?');$st->execute([$u['id']]);$row=$st->fetch();return $row?array_map(fn($v)=>(bool)$v,$row):[];}
function snapshot(array $u): array {
 $c=context($u);$data=[];foreach(schema()['PAGES'] as $m=>$p)$data[$m]=[];
 $rows=db()->query('SELECT * FROM records WHERE deleted_at IS NULL ORDER BY id DESC')->fetchAll();foreach($rows as $r){$m=$r['module'];if(!isset($data[$m])||!may_read($c,$m)||in_array($m,['usuarios','logs','perfis'],true))continue;$v=decode_record($r);if(row_visible($c,$v))$data[$m][]=with_attachments($r,$v);}
 if(is_support($c)){$data['usuarios']=user_rows();$data['logs']=log_rows();$data['perfis']=db()->query("SELECT CONCAT('PER-',role_key) AS id,name,scope,description,status FROM cgm_profiles ORDER BY role_key")->fetchAll();}
 if(is_support($c))foreach($data['perfis'] as &$profile){if($profile['id']==='PER-suporte'){$profile['scope']='Todos os ambientes e unidades';$profile['description']='Acesso integral aos módulos e operações existentes, com auditoria.';}}unset($profile);
 $prefs=preferences($u);foreach(disabled_modules() as $m)$prefs['mod-'.$m]=false;
 return ['db'=>$data,'prefs'=>(object)$prefs,'orgs'=>is_sector($c)?[$c['org']]:orgs(),'context'=>$c,'permissions'=>form_permissions($c,disabled_modules()),'user'=>public_user($u),'disabled'=>disabled_modules(),'env'=>env_value('APP_ENV','teste'),'serverTime'=>date('c'),'checkItems'=>checklist_items()];
}
function textval(mixed $v,string $label,int $max=10000): string {if(!is_scalar($v)||is_bool($v))throw new HttpError('Campo inválido: '.$label);$v=trim((string)$v);if(strlen($v)>$max||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$v))throw new HttpError('Conteúdo inválido: '.$label);return $v;}
function validated(string $m,array $data,array $c): array {
 $p=schema()['PAGES'][$m];$result=[];
 foreach($p['columns'] as $col){$k=$col['key'];if($k==='id')continue;$v=textval($data[$k]??'',$col['label'],in_array($k,['org','email','status','type','role','priority'],true)||($m==='secretarias'&&$k==='name')?190:1000);if($k==='org'&&is_sector($c))$v=$c['org'];if(in_array($k,['subject','name','org','status','email'],true)&&$v==='')throw new HttpError('Preencha '.$col['label'].'.');
 if($v!=='')switch($col['type']){case 'email':if(!filter_var($v,FILTER_VALIDATE_EMAIL))throw new HttpError('E-mail inválido.');break;case 'org':if(!in_array($v,orgs(),true))throw new HttpError('Selecione uma secretaria ativa.');break;case 'select':if(!in_array($v,$k==='status'?$p['statuses']:$col['options'],true))throw new HttpError('Opção inválida: '.$col['label']);break;case 'date':$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)throw new HttpError('Data inválida: '.$col['label']);break;case 'money':case 'number':if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>999999999999||($col['type']==='number'&&floor((float)$v)!=(float)$v))throw new HttpError('Valor inválido: '.$col['label']);if(in_array($k,['prob','impact'],true)&&((float)$v<1||(float)$v>5))throw new HttpError('Use valores de 1 a 5.');$v=$col['type']==='number'?(int)$v:number_format((float)$v,2,'.','');break;}
 $result[$k]=$v;}
 foreach(array_merge(['notes'],$m==='achados'?['ach0','ach1','ach2','ach3']:[]) as $k)$result[$k]=textval($data[$k]??'',$k,60000);return $result;
}
function history(array &$v,array $u,string $action): void {$v['_new_history'][]=$action;}
function next_code(string $m): string {$pdo=db();$pdo->prepare('INSERT INTO sequences(module,last_number) VALUES(?,0) ON DUPLICATE KEY UPDATE module=VALUES(module)')->execute([$m]);$st=$pdo->prepare('SELECT last_number FROM sequences WHERE module=? FOR UPDATE');$st->execute([$m]);$n=(int)$st->fetchColumn()+1;$pdo->prepare('UPDATE sequences SET last_number=? WHERE module=?')->execute([$n,$m]);$prefix=schema()['PAGES'][$m]['prefix'];$prefix=preg_replace('/-2026$/','-'.date('Y'),$prefix);return $prefix.'-'.str_pad((string)$n,$m==='processos'?4:3,'0',STR_PAD_LEFT);}
function encode(array $v): string {return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}
function check_version(array $r,array $in): void {if((int)($in['version']??0)!==(int)$r['version'])throw new HttpError('Registro alterado por outro usuário. Recarregue e tente novamente.',409);}
function store_uploads(int $record,array $u,array &$created): void {
 $fs=$_FILES['files']??null;if(!$fs)return;if(!is_array($fs['name'])||count($fs['name'])>10)throw new HttpError('Máximo de 10 anexos por envio.');
 $allowed=['application/pdf'=>['pdf'],'image/jpeg'=>['jpg','jpeg'],'image/png'=>['png'],'text/plain'=>['txt','csv'],'application/zip'=>['docx','xlsx','odt','ods'],'application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>['docx'],'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'=>['xlsx']];
 foreach($fs['name'] as $i=>$name){if($fs['error'][$i]===UPLOAD_ERR_NO_FILE)continue;if($fs['error'][$i]!==UPLOAD_ERR_OK||$fs['size'][$i]>10*1024*1024)throw new HttpError('Anexo inválido ou maior que 10 MB.');$name=basename(str_replace('\\','/',$name));$name=textval($name,'nome do arquivo',240);$tmp=$fs['tmp_name'][$i];$mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));if(!in_array($ext,$allowed[$mime]??[],true))throw new HttpError('Formato de anexo não permitido: '.$name);$stored=bin2hex(random_bytes(32));$path=APP_ROOT.'/storage/uploads/'.$stored;if(!move_uploaded_file($tmp,$path))throw new HttpError('Não foi possível armazenar o anexo.',500);$created[]=$path;chmod($path,0600);db()->prepare('INSERT INTO attachments(record_id,filename,stored_name,mime,size_bytes,sha256,created_by) VALUES(?,?,?,?,?,?,?)')->execute([$record,$name,$stored,$mime,filesize($path),hash_file('sha256',$path),$u['id']]);}
}
function save_user(array $u,array $in,array $data): string {
 require_once __DIR__.'/auth.php';$roles=array_column(schema()['ROLES'],'name');$keys=array_keys(schema()['ROLES']);$idx=array_search($data['role'],$roles,true);if($idx===false)throw new HttpError('Perfil inválido.');$r=$keys[$idx];$email=strtolower($data['email']);$active=$data['status']==='Ativo'?1:0;$pass=$in['password']??'';if(!is_string($pass)||strlen($pass)>128)throw new HttpError('Senha inválida.');$code=$in['id']??'';
 if($code){if(!preg_match('/^USR-(\d+)$/',$code,$match))throw new HttpError('Usuário inválido.');$id=(int)$match[1];if($id===(int)$u['id']&&(!$active||$r!=='suporte'))throw new HttpError('Não é possível desativar ou remover seu próprio acesso de suporte.');$st=db()->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');$st->execute([$id]);if(!$st->fetch())throw new HttpError('Usuário não encontrado.',404);db()->prepare('UPDATE users SET name=?,email=?,username=?,role=?,org=?,active=?,notes=? WHERE id=?')->execute([$data['name'],$email,$email,$r,$data['org'],$active,$data['notes'],$id]);if($pass!==''){if(!password_secure($pass))throw new HttpError('Senha: mínimo 8 caracteres, maiúscula, minúscula, número e símbolo.');db()->prepare('UPDATE users SET password_hash=?,must_change_password=1,failed_attempts=0,locked_until=NULL WHERE id=?')->execute([password_hash($pass,PASSWORD_ARGON2ID),$id]);}}
 else{if(!password_secure($pass))throw new HttpError('Defina senha inicial com 8 caracteres, maiúscula, minúscula, número e símbolo.');db()->prepare('INSERT INTO users(username,email,name,role,org,password_hash,active,must_change_password,created_by,notes) VALUES(?,?,?,?,?,?,?,1,?,?)')->execute([$email,$email,$data['name'],$r,$data['org'],password_hash($pass,PASSWORD_ARGON2ID),$active,$u['id'],$data['notes']]);$id=(int)db()->lastInsertId();}$code='USR-'.$id;audit_log('usuario.salvo','usuarios',$code);return $code;
}
