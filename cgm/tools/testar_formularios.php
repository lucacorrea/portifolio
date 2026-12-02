<?php
if(PHP_SAPI!=='cli')exit;
require_once __DIR__.'/../app/modules.php';
function ensure($x,$msg){if(!$x)throw new RuntimeException($msg);}
$u=['role'=>'suporte','org'=>'CGM'];$_SESSION['view_role']='cgm';$_SESSION['view_org']='';$c=context($u);
ensure($c['readonly']===(env_value('APP_ENV','teste')!=='teste'),'Modo de troca de ambiente');
$all=[];$roles=[];
foreach(array_keys(schema()['ROLES']) as $r){$c=['role'=>$r,'readonly'=>false];$roles[$r]=form_permissions($c,[]);foreach($roles[$r] as $m=>$p)if($p['save'])$all[$m]=true;}
ensure(count($all)===30,'30 formulários de cadastro');
ensure(!$roles['gestao']['processos']['save'],'Gestão somente consulta');
ensure(!$roles['secretaria']['notificacoes']['save']&&$roles['secretaria']['notificacoes']['transition'],'Secretaria responde notificações sem criar');
ensure(!$roles['secretaria']['controle']['save'],'Secretaria sem acesso a controle interno');
ensure($roles['cgm']['controle']['save']&&$roles['cgm']['controle']['check'],'CGM pode cadastrar e conferir');
ensure(!form_permissions(['role'=>'cgm','readonly'=>true],[])['processos']['save'],'Consulta técnica não escreve');
ensure(!form_permissions(['role'=>'cgm','readonly'=>false],['processos'])['processos']['save'],'Módulo desativado não escreve');
$sql=file_get_contents(APP_ROOT.'/database/INSTALACAO_COMPLETA.sql');
foreach(module_tables() as $m){ensure(preg_match('/CREATE TABLE IF NOT EXISTS `'.module_table($m).'` \((.*?)\) ENGINE/s',$sql,$match),$m.' tabela');foreach(form_columns($m) as $col)ensure(str_contains($match[1],'`'.$col['key'].'`'),$m.'.'.$col['key']);}
echo json_encode($roles,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
