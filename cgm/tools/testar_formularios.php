<?php
if(PHP_SAPI!=='cli')exit;
require_once __DIR__.'/../app/modules.php';
function ensure($x,$msg){if(!$x)throw new RuntimeException($msg);}
$u=['role'=>'suporte','org'=>'CGM'];
$all=[];$roles=[];
foreach(array_keys(schema()['ROLES']) as $r){$c=['role'=>$r,'actor_role'=>$r,'readonly'=>false,'org'=>'A'];$roles[$r]=form_permissions($c,[]);foreach($roles[$r] as $m=>$p)if($p['save'])$all[$m]=true;}
ensure(count($all)===30,'30 formulários de cadastro');
ensure(!$roles['gestao']['processos']['save'],'Gestão institucional somente consulta');
ensure(!$roles['secretaria']['notificacoes']['save']&&$roles['secretaria']['notificacoes']['transition'],'Secretaria responde notificações sem criar');
ensure(!$roles['secretaria']['controle']['save'],'Secretaria sem acesso a controle interno');
ensure($roles['cgm']['controle']['save']&&$roles['cgm']['controle']['check'],'CGM pode cadastrar e conferir');
ensure(!form_permissions(['role'=>'cgm','readonly'=>true],[])['processos']['save'],'Consulta não escreve');
ensure(!form_permissions(['role'=>'cgm','readonly'=>false],['processos'])['processos']['save'],'Módulo desativado não escreve para CGM');
foreach(array_keys(schema()['ROLES']) as $r){
 $_SESSION['view_role']=$r;$_SESSION['view_org']='A';$c=context($u);
 ensure(!$c['readonly']&&is_support($c)&&!is_sector($c),'Suporte integral: '.$r);
 ensure(row_visible($c,['org'=>'B'])&&row_visible($c,[]),'Suporte sem isolamento indevido');
 foreach(schema()['NAV'] as $groups)foreach($groups as $g)foreach($g[1] as $m)ensure(allowed($c,$m),'Visibilidade: '.$m);
 $p=form_permissions($c,array_keys(schema()['PAGES']));
 ensure(count(array_filter($p,fn($a)=>$a['save']))===30,'Todos os formulários: '.$r);
 foreach(schema()['PAGES'] as $m=>$page){ensure($p[$m]['transition']===(!empty($page['workflow'])&&empty($page['readonly'])),'Tramitação: '.$m);ensure($p[$m]['check']===(!empty($page['check'])&&empty($page['readonly'])),'Checklist: '.$m);}
 $roles['suporte:'.$r]=$p;
}
// Sessão de troca de ambiente não concede privilégios a uma conta institucional.
foreach(['cgm','secretaria','gestao'] as $r){$c=context(['role'=>$r,'org'=>'A']);ensure(!is_support($c)&&$c['role']===$r,'Perfil real preservado');ensure(!allowed($c,'usuarios'),'Usuários protegidos');}
$sql=file_get_contents(APP_ROOT.'/database/INSTALACAO_COMPLETA.sql');
foreach(module_tables() as $m){ensure(preg_match('/CREATE TABLE IF NOT EXISTS `'.module_table($m).'` \((.*?)\) ENGINE/s',$sql,$match),$m.' tabela');foreach(form_columns($m) as $col)ensure(str_contains($match[1],'`'.$col['key'].'`'),$m.'.'.$col['key']);}
echo json_encode($roles,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
