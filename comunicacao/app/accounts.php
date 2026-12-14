<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
const DUMMY_HASH='$2y$12$qGEawMEQo3U5EiT6RlRAK.oOqSQUMvnqIKA.Wqe6LusTHxPsvYnp2';
function limitLogin(PDO $db,string $bucket,int $limit): bool {
 // Atomic UPSERT under InnoDB lock; window uses UTC database time.
 $db->beginTransaction();
 try{
  $q=$db->prepare("INSERT INTO limites_login(bucket,attempts,window_until) VALUES(?,1,UTC_TIMESTAMP()+INTERVAL 15 MINUTE) ON DUPLICATE KEY UPDATE attempts=IF(window_until<=UTC_TIMESTAMP(),1,LEAST(attempts+1,100000)),window_until=IF(window_until<=UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 15 MINUTE,window_until)");
  $q->execute([$bucket]);$q=$db->prepare('SELECT attempts FROM limites_login WHERE bucket=? FOR UPDATE');$q->execute([$bucket]);
  $allowed=(int)$q->fetchColumn()<=$limit;$db->commit();return $allowed;
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function loginAccount(PDO $db,string $email,string $password,string $ip): ?array {
 $email=normalizedEmail($email);
 $ipBucket=hash('sha256','ip|'.$ip);$pair=hash('sha256','pair|'.$ip.'|'.$email);
 if(!limitLogin($db,$ipBucket,100)||!limitLogin($db,$pair,8))return null;
 $u=false;
 if(validEmail($email)){$q=$db->prepare('SELECT * FROM usuarios WHERE email=?');$q->execute([$email]);$u=$q->fetch();}
 $verified=password_verify(strlen($password)<=72&&!str_contains($password,"\0")?$password:'invalid',$u?$u['password_hash']:DUMMY_HASH);
 if(!$u||!$verified||!validPassword($password)||!(int)$u['active'])return null;
 $db->beginTransaction();
 try{
  $q=$db->prepare('SELECT * FROM usuarios WHERE id=? FOR UPDATE');$q->execute([$u['id']]);$fresh=$q->fetch();
  if(!$fresh||!(int)$fresh['active']||!hash_equals((string)$fresh['auth_version'],(string)$u['auth_version'])){$db->rollBack();return null;}
  if(password_needs_rehash($fresh['password_hash'],passwordAlgorithm(),passwordOptions())){$q=$db->prepare('UPDATE usuarios SET password_hash=? WHERE id=?');$q->execute([securePasswordHash($password),$u['id']]);}
  $q=$db->prepare('UPDATE usuarios SET last_login_at=UTC_TIMESTAMP() WHERE id=?');$q->execute([$u['id']]);
  audit($db,'login',(int)$u['id'],(int)$u['id']);$q=$db->prepare('DELETE FROM limites_login WHERE bucket=?');$q->execute([$pair]);$db->commit();return $fresh;
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function assertSupport(PDO $db,int $id,?string $version=null): void {
 $q=$db->prepare('SELECT role_code,active,must_change_password,auth_version FROM usuarios WHERE id=? FOR UPDATE');$q->execute([$id]);$u=$q->fetch();
 if(!$u||$u['role_code']!=='suporte'||!(int)$u['active']||(int)$u['must_change_password']||($version!==null&&!hash_equals((string)$u['auth_version'],$version)))throw new DomainException('Ação não autorizada ou sessão desatualizada.');
}
function createAccount(PDO $db,string $name,string $email,string $role,string $password,?int $actor,?string $version=null): int {
 $name=trim($name);$email=normalizedEmail($email);
 if($name===''||strlen($name)>150||!validEmail($email)||!validPassword($password)||!isset(ROLE_LABELS[$role])||($actor===null?$role!=='suporte':($role==='suporte'||$version===null)))throw new DomainException('Confira nome, e-mail, perfil e senha temporária (12 a 72 bytes).');
 $db->beginTransaction();
 try{
  if($actor!==null)assertSupport($db,$actor,$version);
  $q=$db->prepare('INSERT INTO usuarios(name,email,role_code,password_hash) VALUES(?,?,?,?)');
  $q->execute([$name,$email,$role,securePasswordHash($password)]);$id=(int)$db->lastInsertId();
  audit($db,'account_created',$actor,$id);$db->commit();return $id;
 }catch(PDOException $e){if($db->inTransaction())$db->rollBack();if($e->getCode()==='23000')throw new DomainException('Não foi possível cadastrar: e-mail já utilizado ou dados inválidos.');throw $e;}
 catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function supportChange(PDO $db,array $actor,int $target,string $action,string $password=''): void {
 if(!allows($actor['role_code'],'accounts')||$target===(int)$actor['id'])throw new DomainException('Ação não autorizada.');
 if($action==='reset'&&!validPassword($password))throw new DomainException('Use senha temporária de 12 a 72 bytes.');
 $db->beginTransaction();
 try{
  assertSupport($db,(int)$actor['id'],(string)$actor['auth_version']);
  $q=$db->prepare('SELECT id,role_code,active FROM usuarios WHERE id=? FOR UPDATE');$q->execute([$target]);$u=$q->fetch();
  if(!$u||!operationalRole($u['role_code']))throw new DomainException('Conta operacional não encontrada.');
  if($action==='reset'){$q=$db->prepare('UPDATE usuarios SET password_hash=?,must_change_password=1,auth_version=auth_version+1 WHERE id=?');$q->execute([securePasswordHash($password),$target]);}
  elseif(in_array($action,['enable','disable'],true)){$q=$db->prepare('UPDATE usuarios SET active=?,auth_version=auth_version+1 WHERE id=?');$q->execute([$action==='enable'?1:0,$target]);}
  else throw new DomainException('Ação inválida.');
  audit($db,'account_'.$action,(int)$actor['id'],$target);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function changeOwnPassword(PDO $db,array $u,string $old,string $new,string $confirmation): void {
 if(!validPassword($new)||$new!==$confirmation||$old===$new)throw new DomainException('Use uma nova senha de 12 a 72 bytes e confirme corretamente.');
 $db->beginTransaction();
 try{
  $q=$db->prepare('SELECT * FROM usuarios WHERE id=? FOR UPDATE');$q->execute([$u['id']]);$fresh=$q->fetch();
  if(!$fresh||!(int)$fresh['active']||!hash_equals((string)$fresh['auth_version'],(string)$u['auth_version'])||!validPassword($old)||!password_verify($old,$fresh['password_hash']))throw new DomainException('Senha atual incorreta ou sessão desatualizada.');
  $q=$db->prepare('UPDATE usuarios SET password_hash=?,must_change_password=0,auth_version=auth_version+1 WHERE id=?');$q->execute([securePasswordHash($new),$u['id']]);
  audit($db,'password_changed',(int)$u['id'],(int)$u['id']);$db->commit();
  $fresh['auth_version']=(string)((int)$fresh['auth_version']+1);rotateIdentity($fresh);
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
