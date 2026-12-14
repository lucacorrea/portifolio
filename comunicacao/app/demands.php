<?php
declare(strict_types=1);
require_once __DIR__.'/demand_rules.php';
function demandTx(PDO $db,callable $fn): mixed {
 $db->beginTransaction();try{$v=$fn();$db->commit();return $v;}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function lockDemandActor(PDO $db,array $u): void {
 $q=$db->prepare('SELECT role_code,active,must_change_password,auth_version FROM usuarios WHERE id=? FOR UPDATE');$q->execute([$u['id']]);$a=$q->fetch();
 if(!$a||!(int)$a['active']||(int)$a['must_change_password']||$a['role_code']!==$u['role_code']||!hash_equals((string)$a['auth_version'],(string)$u['auth_version']))throw new DomainException('Sessão desatualizada. Entre novamente.');
}
function demandEvent(PDO $db,int $id,int $actor,string $action,?string $from,string $to,array $details=[]): void {
 $q=$db->prepare('INSERT INTO historico_demanda(demand_id,actor_id,action,from_state,to_state,details) VALUES(?,?,?,?,?,?)');$q->execute([$id,$actor,$action,$from,$to,json_encode($details,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
}
function demandFetch(PDO $db,array $u,int $id,bool $lock=false): array {
 [$scope,$args]=demandScope($u);$q=$db->prepare('SELECT d.* FROM demandas d WHERE d.id=? AND ('.$scope.')'.($lock?' FOR UPDATE':''));
 $q->execute([$id,...$args]);$d=$q->fetch();if(!$d)throw new DomainException('Demanda não encontrada ou não autorizada.');return $d;
}
function demandCreate(PDO $db,array $u,array $p): int {
 if(!demandActionAllowed($u['role_code'],'request'))throw new DomainException('Ação não autorizada.');
 $v=requestValues($p);
 return demandTx($db,function()use($db,$u,$v){
  lockDemandActor($db,$u);
  $q=$db->prepare('SELECT id FROM demandas WHERE creator_id=? AND request_key=?');$q->execute([$u['id'],$v['key']]);if($id=$q->fetchColumn())return (int)$id;
  $q=$db->prepare('INSERT INTO demandas(request_key,creator_id,title,org,requester,description,origin,has_office,office_ref,desired_date,place) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
  $q->execute([$v['key'],$u['id'],$v['title'],$v['org'],$v['requester'],$v['description'],$v['origin'],$v['has_office'],$v['office_ref']?:null,$v['desired_date'],$v['place']?:null]);$id=(int)$db->lastInsertId();
  global $config;$year=(new DateTimeImmutable('now',new DateTimeZone($config['timezone'])))->format('Y');
  $protocol=sprintf('DEM-%s-%06d',$year,$id);
  $q=$db->prepare('UPDATE demandas SET protocol=? WHERE id=?');$q->execute([$protocol,$id]);
  demandEvent($db,$id,(int)$u['id'],'request_created',null,'received',['protocol'=>$protocol]);return $id;
 });
}
function eligibleTeam(PDO $db): array {
 return $db->query("SELECT u.id,u.name,u.role_code,(SELECT COUNT(*) FROM equipes_demanda t JOIN demandas d ON d.id=t.demand_id WHERE t.user_id=u.id AND d.state NOT IN ('finished','cancelled')) AS workload FROM usuarios u WHERE u.active=1 AND u.role_code IN ('influencer','editor_video') ORDER BY workload,u.name,u.id")->fetchAll();
}
function teamConflicts(PDO $db,array $ids,string $day,int $exclude=0): array {
 if(!$ids)return [];$in=implode(',',array_fill(0,count($ids),'?'));
 $q=$db->prepare("SELECT DISTINCT a.user_id FROM indisponibilidades_equipe a WHERE a.removed_at IS NULL AND a.user_id IN ($in) AND a.start_date<=? AND a.end_date>=?");$q->execute([...$ids,$day,$day]);$out=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
 $q=$db->prepare("SELECT DISTINCT t.user_id FROM equipes_demanda t JOIN demandas d ON d.id=t.demand_id JOIN usuarios u ON u.id=t.user_id WHERE t.user_id IN ($in) AND u.role_code='influencer' AND d.id<>? AND d.shoot=? AND d.state='capture'");$q->execute([...$ids,$exclude,$day]);
 return array_values(array_unique([...$out,...array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN))]));
}
function demandMutate(PDO $db,array $u,string $action,array $p): int {
 $id=demandId($p['id']??null);
 return demandTx($db,function()use($db,$u,$action,$p,$id){
  lockDemandActor($db,$u);$d=demandFetch($db,$u,$id,true);
  if(!demandActionAllowed($u['role_code'],$action,$d['state']))throw new DomainException('Ação não permitida nesta etapa.');
  if(demandId($p['revision']??null)!==(int)$d['revision'])throw new DomainException('A demanda foi alterada. Reabra o registro.');
  $actor=(int)$u['id'];$from=$d['state'];$to=$from;$details=[];
  if($action==='triage'){
   $to='planning';$q=$db->prepare("UPDATE demandas SET planner_id=?,state='planning',revision=revision+1 WHERE id=?");$q->execute([$actor,$id]);
  }elseif($action==='office'){
   $ref=demandText($p,'office_ref',120);$details=['previous'=>$d['office_ref'],'reference'=>$ref];
   $q=$db->prepare('UPDATE demandas SET has_office=1,office_ref=?,revision=revision+1 WHERE id=?');$q->execute([$ref,$id]);
  }elseif($action==='cancel'){
   $details=['reason'=>demandText($p,'reason',2000)];$to='cancelled';$q=$db->prepare("UPDATE demandas SET state='cancelled',revision=revision+1 WHERE id=?");$q->execute([$id]);
  }elseif($action==='plan'){
   // Lock eligible accounts in stable ID order, serializing planning with availability changes.
   $q=$db->query("SELECT id,role_code FROM usuarios WHERE active=1 AND role_code IN ('influencer','editor_video') ORDER BY id FOR UPDATE");
   $eligible=[];foreach($q->fetchAll() as $row)$eligible[(int)$row['id']]=$row['role_code'];
   $v=planValues($p,$eligible);$conflicts=teamConflicts($db,$v['team'],$v['shoot'],$id);
   if($conflicts&&($p['confirm_conflicts']??'')!=='1'){
    $in=implode(',',array_fill(0,count($conflicts),'?'));$q=$db->prepare("SELECT name FROM usuarios WHERE id IN ($in) ORDER BY name");$q->execute($conflicts);
    throw new DomainException('Alertas de agenda: '.implode(', ',$q->fetchAll(PDO::FETCH_COLUMN)).'. Revise a equipe e confirme explicitamente se necessário.');
   }
   $q=$db->prepare('INSERT INTO equipes_demanda(demand_id,user_id) VALUES(?,?)');foreach($v['team'] as $person)$q->execute([$id,$person]);
   $q=$db->prepare("UPDATE demandas SET state='capture',planner_id=?,lead_id=?,editor_id=?,brief=?,scenes=?,priority=?,shoot=?,edit_due=?,review_due=?,deadline=?,place=?,revision=revision+1 WHERE id=?");
   $q->execute([$actor,$v['lead'],$v['editor'],$v['brief'],$v['scenes'],$v['priority'],$v['shoot'],$v['edit_due'],$v['review_due'],$v['deadline'],$v['place'],$id]);
   $to='capture';$details=$v+['conflicts_confirmed'=>$conflicts];
  }
  demandEvent($db,$id,$actor,$action,$from,$to,$details);return $id;
 });
}
function demandList(PDO $db,array $u,string $search,string $state,int $offset): array {
 [$scope,$args]=demandScope($u);$where='('.$scope.')';
 if($state!==''&&isset(DEMAND_STATES[$state])){$where.=' AND d.state=?';$args[]=$state;}
 if($search!==''){$where.=' AND (d.protocol LIKE ? OR d.title LIKE ? OR d.org LIKE ?)';$like='%'.$search.'%';array_push($args,$like,$like,$like);}
 $q=$db->prepare('SELECT COUNT(*) FROM demandas d WHERE '.$where);$q->execute($args);$count=(int)$q->fetchColumn();
 $q=$db->prepare('SELECT d.* FROM demandas d WHERE '.$where.' ORDER BY d.id DESC LIMIT 25 OFFSET ?');foreach($args as $i=>$a)$q->bindValue($i+1,$a,is_int($a)?PDO::PARAM_INT:PDO::PARAM_STR);$q->bindValue(count($args)+1,$offset,PDO::PARAM_INT);$q->execute();
 return [$q->fetchAll(),$count];
}
function demandDetail(PDO $db,array $u,int $id): array {
 $d=demandFetch($db,$u,$id);$q=$db->prepare('SELECT t.user_id,u.name,u.role_code,u.active FROM equipes_demanda t JOIN usuarios u ON u.id=t.user_id WHERE t.demand_id=? ORDER BY u.name');$q->execute([$id]);$team=$q->fetchAll();
 // Operational staff need task details, not internal audit contents.
 $events=[];if(in_array($u['role_code'],['admin','diretor','recepcao','editor_video','secretario'],true)){$q=$db->prepare('SELECT e.*,u.name AS actor FROM historico_demanda e JOIN usuarios u ON u.id=e.actor_id WHERE demand_id=? ORDER BY e.id DESC LIMIT 100');$q->execute([$id]);$events=$q->fetchAll();}
 return [$d,$team,$events];
}
function availabilityChange(PDO $db,array $u,string $action,array $p): void {
 if(!demandActionAllowed($u['role_code'],$action))throw new DomainException('Ação não autorizada.');
 demandTx($db,function()use($db,$u,$action,$p){
  lockDemandActor($db,$u);
  if($action==='availability-remove'){
   $id=demandId($p['id']??null);$q=$db->prepare('SELECT user_id FROM indisponibilidades_equipe WHERE id=?');$q->execute([$id]);$person=$q->fetchColumn();if(!$person)throw new DomainException('Período não encontrado.');
   $q=$db->prepare('SELECT id FROM usuarios WHERE id=? FOR UPDATE');$q->execute([$person]);$q->fetch();
   $q=$db->prepare('UPDATE indisponibilidades_equipe SET removed_at=UTC_TIMESTAMP(),removed_by=? WHERE id=? AND removed_at IS NULL');$q->execute([$u['id'],$id]);if(!$q->rowCount())throw new DomainException('Período já removido.');audit($db,'availability_removed',(int)$u['id'],(int)$person);return;
  }
  $person=demandId($p['person']??null);$start=demandDate($p['start']??null);$end=demandDate($p['end']??null);if($start>$end)throw new DomainException('Período inválido.');
  $q=$db->prepare("SELECT id FROM usuarios WHERE id=? AND active=1 AND role_code IN ('influencer','editor_video') FOR UPDATE");$q->execute([$person]);if(!$q->fetch())throw new DomainException('Profissional não elegível.');
  $q=$db->prepare('SELECT id FROM indisponibilidades_equipe WHERE user_id=? AND removed_at IS NULL AND start_date<=? AND end_date>=? LIMIT 1');$q->execute([$person,$end,$start]);if($q->fetch())throw new DomainException('Já existe período sobreposto.');
  $q=$db->prepare('INSERT INTO indisponibilidades_equipe(user_id,start_date,end_date,created_by) VALUES(?,?,?,?)');$q->execute([$person,$start,$end,$u['id']]);audit($db,'availability_created',(int)$u['id'],$person);
 });
}
function availabilityList(PDO $db): array {return $db->query('SELECT a.*,u.name FROM indisponibilidades_equipe a JOIN usuarios u ON u.id=a.user_id WHERE a.removed_at IS NULL ORDER BY a.start_date DESC,a.id DESC LIMIT 100')->fetchAll();}
