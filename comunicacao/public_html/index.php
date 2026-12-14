<?php
declare(strict_types=1);
try {
 require dirname(__DIR__).'/app/accounts.php';
 require dirname(__DIR__).'/app/demands.php';
 require dirname(__DIR__).'/app/workflow.php';
 startWeb();
 $method=$_SERVER['REQUEST_METHOD']??'GET';
 if(!in_array($method,['GET','POST'],true)){http_response_code(405);exit;}
 $action=$method==='POST'?field('action'):'';
 if($method==='POST'&&!csrfValid($_POST['csrf']??null)){http_response_code(403);exit('Solicitação inválida. Recarregue a página.');}
 // Logout always clears identity, even when the database is unavailable.
 if($action==='logout'){
  $id=isset($_SESSION['uid'])?(int)$_SESSION['uid']:null;
  endIdentity();
  if($id!==null){try{audit(db(),'logout',$id,$id);}catch(Throwable){error_log('SECOM: falha no registro de logout.');}}
  flash('Sessão encerrada.');header('Location: login.php',true,303);exit;
 }
 $u=isset($_SESSION['uid'])?currentUser(db()):null;
 if(isset($_GET['download'])){if(!$u||(int)$u['must_change_password']){http_response_code(403);exit;}try{wfDownload(db(),$u,demandId($_GET['download']));}catch(DomainException $e){http_response_code(404);exit(h($e->getMessage()));}}
 if($method==='POST'){
  try{
   if($action==='login'&&!$u){
    $found=loginAccount(db(),field('email'),field('password'),(string)($_SERVER['REMOTE_ADDR']??'unknown'));
    if(!$found)throw new DomainException('Acesso não autorizado. Confira os dados ou tente novamente mais tarde.');
    rotateIdentity($found);flash('Acesso realizado.');
   }elseif(!$u){throw new DomainException('Faça login para continuar.');}
   elseif($action==='password'){changeOwnPassword(db(),$u,field('old'),field('new'),field('confirmation'));flash('Senha atualizada.');}
   elseif((int)$u['must_change_password']){throw new DomainException('Altere a senha temporária antes de continuar.');}
   elseif(in_array($action,WF_ACTIONS,true)){
    $id=demandId($_POST['id']??null);try{wfChange(db(),$u,$action,$_POST);flash('Registro salvo com sucesso.');}catch(DomainException $e){flash($e->getMessage());}header('Location: index.php?sec=demands&id='.$id,true,303);exit;
   }elseif(in_array($action,['request','office','triage','plan','cancel','availability','availability-remove'],true)){
    if(!demandReader($u['role_code'])){http_response_code(403);exit('Ação não autorizada.');}
    $target=in_array($action,['availability','availability-remove'],true)?'teams':'demands';
    try{
     if($action==='request'){$id=demandCreate(db(),$u,$_POST);$target.='&id='.$id;}
     elseif(in_array($action,['availability','availability-remove'],true))availabilityChange(db(),$u,$action,$_POST);
     else{$id=demandMutate(db(),$u,$action,$_POST);$target.='&id='.$id;}
     unset($_SESSION['demand_form_error']);flash('Registro salvo com sucesso.');
    }catch(DomainException $e){
     if(!in_array($action,['request','availability','availability-remove'],true)){
      $id=filter_var(field('id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
      if($id)$target.='&id='.$id;
     }
     // Keep only the submitted operational form, scoped to this authenticated session.
     if(in_array($action,['request','plan'],true)&&demandActionAllowed($u['role_code'],$action,$action==='plan'?'planning':'')){
      $keys=['request_key','title','org','requester','description','origin','has_office','office_ref','desired_date','place','id','revision','team','lead','editor','shoot','edit_due','review_due','deadline','brief','scenes','priority'];
      $draft=array_intersect_key($_POST,array_flip($keys));
      if(strlen(serialize($draft))<=48000)$_SESSION['demand_form_error']=['action'=>$action,'values'=>$draft];
     }
     flash($e->getMessage());
    }
    header('Location: index.php?sec='.$target,true,303);exit;
   }elseif($action==='create'&&allows($u['role_code'],'accounts')){
    $role=field('role');if(!operationalRole($role))throw new DomainException('Perfil não autorizado.');
    createAccount(db(),field('name'),field('email'),$role,field('password'),(int)$u['id'],(string)$u['auth_version']);flash('Conta cadastrada. Entregue a senha temporária por um canal seguro.');
   }elseif(in_array($action,['enable','disable','reset'],true)&&allows($u['role_code'],'accounts')){
    $id=filter_var(field('target'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)throw new DomainException('Conta inválida.');
    supportChange(db(),$u,$id,$action,field('password'));flash('Conta atualizada. Sessões anteriores foram revogadas.');
   }else{http_response_code(403);exit('Ação não autorizada.');}
  }catch(DomainException $e){flash($e->getMessage());}
  if(!isset($_SESSION['uid'])){header('Location: login.php',true,303);exit;}
  redirectHome();
 }
 // Login dedicado; nenhum painel é renderizado sem sessão válida.
 if(!$u&&!defined('SECOM_LOGIN_ENTRY')){header('Location: login.php',true,302);exit;}
 if($u&&defined('SECOM_LOGIN_ENTRY')){redirectHome();}
 $forced=$u&&(int)$u['must_change_password'];
 $section=is_string($_GET['sec']??null)?$_GET['sec']:'home';
 if(!in_array($section,['home','accounts','audit','password','demands','teams','notifications','archive'],true))$section='home';
 if($u&&!$forced&&in_array($section,['accounts','audit'],true)&&!allows($u['role_code'],$section)){http_response_code(403);$section='home';flash('Área não autorizada.');}
 if($u&&!$forced&&(($section==='demands'&&!demandReader($u['role_code']))||($section==='teams'&&!in_array($u['role_code'],['admin','diretor'],true)))){http_response_code(403);$section='home';flash('Área não autorizada.');}
 if($forced)$section='password';
 $users=[];$logs=[];$count=0;$offset=max(0,min(1000000,filter_var($_GET['offset']??0,FILTER_VALIDATE_INT)?:0));
 if($u&&!$forced&&$section==='home'&&demandReader($u['role_code'])){[$scope,$args]=demandScope($u);$summary=wfQuery(db(),"SELECT d.state,COUNT(*) AS total FROM demandas d WHERE ($scope) GROUP BY d.state",$args)->fetchAll();}
 if($u&&!$forced&&$section==='accounts'&&allows($u['role_code'],'accounts')){
  $count=(int)db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
  $q=db()->prepare('SELECT id,name,email,role_code,active,must_change_password,last_login_at FROM usuarios ORDER BY name,id LIMIT 50 OFFSET ?');$q->bindValue(1,$offset,PDO::PARAM_INT);$q->execute();$users=$q->fetchAll();
 }
 if($u&&!$forced&&$section==='audit'&&allows($u['role_code'],'audit')){
  $count=(int)db()->query('SELECT COUNT(*) FROM eventos_auditoria')->fetchColumn();
  $q=db()->prepare('SELECT e.id,e.action,e.created_at,a.name AS actor,t.name AS target FROM eventos_auditoria e LEFT JOIN usuarios a ON a.id=e.actor_id LEFT JOIN usuarios t ON t.id=e.target_user_id ORDER BY e.id DESC LIMIT 50 OFFSET ?');$q->bindValue(1,$offset,PDO::PARAM_INT);$q->execute();$logs=$q->fetchAll();
 }
 $demands=[];$demandCount=0;$selectedDemand=null;$people=[];$periods=[];$search='';$state='';$formError=null;
 if($u&&!$forced&&$section==='demands'&&demandReader($u['role_code'])){
  $search=is_string($_GET['q']??null)?substr(trim($_GET['q']),0,180):'';
  $state=is_string($_GET['state']??null)&&isset(DEMAND_STATES[$_GET['state']])?$_GET['state']:'';
  [$demands,$demandCount]=demandList(db(),$u,$search,$state,$offset);
  if(isset($_GET['id'])){try{$selectedDemand=demandDetail(db(),$u,demandId($_GET['id']));}catch(DomainException $e){http_response_code(404);flash($e->getMessage());}}
  if($u['role_code']==='admin'&&$selectedDemand&&$selectedDemand[0]['state']==='planning')$people=eligibleTeam(db());
  $formError=$_SESSION['demand_form_error']??null;unset($_SESSION['demand_form_error']);
 }
 if($u&&!$forced&&$section==='teams'&&in_array($u['role_code'],['admin','diretor'],true)){$people=eligibleTeam(db());$periods=availabilityList(db());}
 if($u&&!$forced&&in_array($section,['notifications','archive'],true)){if(!demandReader($u['role_code'])){http_response_code(403);$section='home';}else{[$scope,$args]=demandScope($u);$recent=wfQuery(db(),"SELECT d.id,d.protocol,d.title,d.state,d.updated_at FROM demandas d WHERE ($scope)".($section==='archive'?" AND d.state IN ('approved','scheduled','published','finished')":'')." ORDER BY d.updated_at DESC LIMIT 100",$args)->fetchAll();}}
 $message=takeFlash();
}catch(Throwable $e){
 $ref=bin2hex(random_bytes(4));error_log('SECOM ['.$ref.'] '.get_class($e).' código '.$e->getCode());
 http_response_code(503);header('Cache-Control: no-store');exit('SECOM: serviço indisponível. Verifique a configuração e o banco com o Suporte. Referência: '.$ref);
}
function token(): void {echo '<input type="hidden" name="csrf" value="'.h(csrfToken()).'">';}
function actionInput(string $action): void {token();echo '<input type="hidden" name="action" value="'.h($action).'">';}
function secomLocalTime(?string $utc): string {global $config;if(!$utc)return '—';try{return (new DateTimeImmutable($utc,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($config['timezone']))->format('d/m/Y H:i');}catch(Throwable){return '—';}}
function pagination(string $section,int $offset,int $count): void {
 if($offset>0)echo '<a class="btn" href="?sec='.h($section).'&amp;offset='.max(0,$offset-50).'">Anterior</a> ';
 if($offset+50<$count)echo '<a class="btn" href="?sec='.h($section).'&amp;offset='.($offset+50).'">Próxima</a>';
}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#0f172a"><title><?=$u?'SECOM • Gestão da Comunicação':'Entrar no SECOM • Prefeitura Municipal de Coari'?></title><link rel="stylesheet" href="assets/style.css"><script defer src="assets/ui.js"></script></head><body>
<?php if(!$u): ?>
<?php require dirname(__DIR__).'/app/login_view.php'; ?>
<?php else: ?>
<div class="shell"><aside class="sidebar"><div><strong class="brand">SECOM</strong><small>Prefeitura Municipal de Coari</small></div><div class="workspace"><?=h(ROLE_LABELS[$u['role_code']])?></div><nav aria-label="Menu principal">
<?php if(!$forced): ?><a href="index.php" class="<?=$section==='home'?'active':''?>">Visão geral</a><?php if(allows($u['role_code'],'accounts')): ?><a href="?sec=accounts" class="<?=$section==='accounts'?'active':''?>">Usuários</a><a href="?sec=audit" class="<?=$section==='audit'?'active':''?>">Auditoria</a><?php endif; ?><?php if(demandReader($u['role_code'])): ?><a href="?sec=demands" class="<?=$section==='demands'?'active':''?>"><?=h(match($u['role_code']){'recepcao'=>'Minhas solicitações','influencer'=>'Minhas captações','editor_video'=>'Central de edição','secretario'=>'Central de análise','social_media'=>'Central de publicação',default=>'Demandas'})?></a><?php endif; ?><?php if(in_array($u['role_code'],['admin','diretor'],true)): ?><a href="?sec=teams" class="<?=$section==='teams'?'active':''?>">Equipes</a><?php endif; ?><?php endif; ?>
<?php if(!$forced&&demandReader($u['role_code'])): ?><a href="?sec=notifications" class="<?=$section==='notifications'?'active':''?>">Notificações</a><a href="?sec=archive" class="<?=$section==='archive'?'active':''?>">Acervo</a><?php endif; ?><a href="?sec=password" class="<?=$section==='password'?'active':''?>">Alterar senha</a><button type="button" data-dialog="logout">Encerrar sessão</button></nav><small>Ambiente de homologação</small></aside>
<main class="main"><header class="top"><span><?=h($u['role_code']==='suporte'?'Ambiente técnico':'Central operacional')?></span><button type="button" class="profile" data-dialog="account"><?=h($u['name'])?> <span>⌄</span></button></header><div class="content">
<?php if($message): ?><div class="notice" role="status"><?=h($message)?></div><?php endif; ?>
<?php if($section==='password'): ?>
<h1>Alterar senha</h1><p><?=$forced?'Primeiro acesso: altere sua senha temporária para liberar o painel.':'Atualize sua senha de acesso.'?></p><section class="panel narrow"><form method="post"><?php actionInput('password'); ?><label>Senha atual<input type="password" name="old" required autocomplete="current-password"></label><label>Nova senha<input type="password" name="new" minlength="12" maxlength="72" required autocomplete="new-password"></label><label>Confirmar senha<input type="password" name="confirmation" minlength="12" maxlength="72" required autocomplete="new-password"></label><small>Mínimo de 12 bytes, máximo de 72 bytes. Use uma senha longa e exclusiva.</small><button type="submit" class="btn primary">Salvar senha</button></form></section>
<?php elseif(in_array($section,['demands','teams'],true)&&demandReader($u['role_code'])): ?>
<?php require dirname(__DIR__).'/app/demand_view.php'; ?>
<?php elseif(in_array($section,['notifications','archive'],true)): ?>
<h1><?=$section==='archive'?'Acervo de demandas':'Atividade recente'?></h1><p>Registros atualizados do seu ambiente de trabalho.</p><section class="panel"><div class="table-wrap"><table><thead><tr><th>Protocolo / tema</th><th>Etapa</th><th>Atualização</th></tr></thead><tbody><?php foreach($recent as $row): ?><tr data-href="<?=h('?sec=demands&id='.$row['id'])?>"><td><a class="row-link" href="<?=h('?sec=demands&id='.$row['id'])?>"><?=h($row['protocol'].' · '.$row['title'])?></a></td><td><?=h(DEMAND_STATES[$row['state']])?></td><td><?=h(secomLocalTime($row['updated_at']))?></td></tr><?php endforeach; ?></tbody></table></div><?php if(!$recent): ?><p>Nenhum registro disponível.</p><?php endif; ?></section>
<?php elseif($section==='accounts'&&allows($u['role_code'],'accounts')): ?>
<div class="page-head"><div><h1>Usuários</h1><p>Gerenciamento exclusivo do Suporte.</p></div><button class="btn primary" type="button" data-dialog="create">Nova conta</button></div><section class="panel"><h2>Contas cadastradas</h2><div class="table-wrap"><table><thead><tr><th>Nome / e-mail</th><th>Perfil</th><th>Situação</th><th>Último acesso</th><th>Ações</th></tr></thead><tbody><?php foreach($users as $person): ?><tr <?php if(operationalRole($person['role_code'])): ?>data-user-dialog="user-<?=h($person['id'])?>"<?php endif; ?>><?php if(operationalRole($person['role_code'])): ?><td><button type="button" class="row-link" data-dialog="user-<?=h($person['id'])?>"><?=h($person['name'])?></button><small><?=h($person['email'])?></small></td><?php else: ?><td><b><?=h($person['name'])?></b><small><?=h($person['email'])?></small></td><?php endif; ?><td><?=h(ROLE_LABELS[$person['role_code']]??'—')?></td><td><?=((int)$person['active']?'Ativa':'Inativa')?><?php if((int)$person['must_change_password']): ?><small>Troca inicial pendente</small><?php endif; ?></td><td><?=h(secomLocalTime($person['last_login_at']))?></td><td><?php if(operationalRole($person['role_code'])): ?><button type="button" class="btn small" data-dialog="user-<?=h($person['id'])?>">Gerenciar</button><?php else: ?>CLI<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><div class="foot"><?=h(count($users))?> de <?=h($count)?> contas <?php pagination('accounts',$offset,$count); ?></div></section>
<dialog id="create"><div class="dialog-head"><h2>Nova conta operacional</h2><button type="button" data-close aria-label="Fechar">×</button></div><form method="post"><?php actionInput('create'); ?><label>Nome<input name="name" maxlength="150" required></label><label>E-mail<input name="email" type="email" maxlength="254" required></label><label>Perfil<select name="role" required><?php foreach(ROLE_LABELS as $key=>$label): if(!operationalRole($key))continue; ?><option value="<?=h($key)?>"><?=h($label)?></option><?php endforeach; ?></select></label><label>Senha temporária<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label><small>O primeiro acesso exige troca de senha.</small><button type="submit" class="btn primary">Cadastrar conta</button></form></dialog>
<?php foreach($users as $person): if(!operationalRole($person['role_code']))continue; ?><dialog id="user-<?=h($person['id'])?>"><div class="dialog-head"><h2><?=h($person['name'])?></h2><button type="button" data-close aria-label="Fechar">×</button></div><p><?=h($person['email'])?> · <?=h(ROLE_LABELS[$person['role_code']])?></p><form method="post"><?php actionInput((int)$person['active']?'disable':'enable'); ?><input type="hidden" name="target" value="<?=h($person['id'])?>"><button type="submit" class="btn <?=((int)$person['active']?'danger':'primary')?>"><?=((int)$person['active']?'Desativar conta e revogar sessões':'Reativar conta')?></button></form><hr><form method="post"><?php actionInput('reset'); ?><input type="hidden" name="target" value="<?=h($person['id'])?>"><label>Nova senha temporária<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label><button type="submit" class="btn">Redefinir senha e revogar sessões</button></form></dialog><?php endforeach; ?>
<?php elseif($section==='audit'&&allows($u['role_code'],'audit')): ?>
<h1>Auditoria de acesso e contas</h1><p>Registros reais do banco, em horário de Coari.</p><section class="panel"><div class="table-wrap"><table><thead><tr><th>Data</th><th>Ação</th><th>Responsável</th><th>Conta</th></tr></thead><tbody><?php foreach($logs as $e): ?><tr><td><?=h(secomLocalTime($e['created_at']))?></td><td><?=h($e['action'])?></td><td><?=h($e['actor']??'CLI / sistema')?></td><td><?=h($e['target']??'—')?></td></tr><?php endforeach; ?></tbody></table></div><div class="foot"><?=h(count($logs))?> de <?=h($count)?> registros <?php pagination('audit',$offset,$count); ?></div></section>
<?php else: ?>
<p class="eyebrow"><?=h(ROLE_LABELS[$u['role_code']])?></p><h1>Visão geral</h1><p>Bem-vindo ao SECOM.</p><section class="banner"><h2>Central de comunicação</h2><p>Acompanhe demandas, equipes, captação, edição, aprovação e publicação.</p></section><?php if(allows($u['role_code'],'accounts')): ?><div class="cards"><a class="panel" href="?sec=accounts"><h2>Usuários</h2><p>Cadastrar e gerenciar contas.</p></a><a class="panel" href="?sec=audit"><h2>Auditoria</h2><p>Consultar eventos de acesso.</p></a></div><?php elseif(demandReader($u['role_code'])): ?><?php if(!empty($summary)): ?><div class="cards"><?php foreach($summary as $item): ?><a class="panel" href="?sec=demands&amp;state=<?=h($item['state'])?>"><h2><?=h($item['total'])?></h2><p><?=h(DEMAND_STATES[$item['state']])?></p></a><?php endforeach; ?></div><?php endif; ?><a class="panel" href="?sec=demands"><h2><?=$u['role_code']==='recepcao'?'Minhas solicitações':'Demandas'?></h2><p>Consultar solicitações, equipes e andamento.</p></a><?php if(in_array($u['role_code'],['admin','diretor'],true)): ?><a class="panel" href="?sec=teams"><h2>Equipes</h2><p>Carga ativa e disponibilidade.</p></a><?php endif; ?><?php else: ?><section class="panel"><h2>Seu ambiente de trabalho</h2><p>Nenhuma atividade disponível neste perfil.</p></section><?php endif; ?>
<?php endif; ?></div><footer>Direitos reservados à Prefeitura Municipal de Coari · SECOM</footer></main>
</div><dialog id="account"><div class="dialog-head"><h2>Minha conta</h2><button type="button" data-close aria-label="Fechar">×</button></div><p><?=h($u['name'])?> · <?=h(ROLE_LABELS[$u['role_code']])?></p><a class="btn" href="?sec=password">Alterar senha</a><button class="btn danger" type="button" data-dialog="logout">Encerrar sessão</button></dialog><dialog id="logout"><div class="dialog-head"><h2>Encerrar sessão?</h2><button type="button" data-close aria-label="Fechar">×</button></div><p>Você retornará à tela de acesso.</p><form method="post"><?php actionInput('logout'); ?><div class="actions"><button type="button" class="btn" data-close>Cancelar</button><button type="submit" class="btn danger">Encerrar sessão</button></div></form></dialog>
<?php endif; ?></body></html>
