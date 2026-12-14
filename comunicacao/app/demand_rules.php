<?php
declare(strict_types=1);
const DEMAND_STATES=['received'=>'Recebida','planning'=>'Em planejamento','capture'=>'Em captação','delivered'=>'Material entregue','editing'=>'Em edição','review'=>'Aguardando análise','revision'=>'Correção solicitada','approved'=>'Aprovada','scheduled'=>'Agendada','published'=>'Publicada','finished'=>'Finalizada','cancelled'=>'Cancelada'];
const DEMAND_ORIGINS=['Atendimento presencial','Telefone','E-mail','Solicitação interna','Outro'];
function demandText(array $data,string $key,int $max,bool $required=true): string {
 $v=trim(is_string($data[$key]??null)?$data[$key]:'');
 if(($required&&$v==='')||strlen($v)>$max||str_contains($v,"\0"))throw new DomainException('Confira o campo: '.$key.'.');
 return $v;
}
function demandDate(mixed $v,bool $required=true): ?string {
 if(!$required&&($v===null||$v===''))return null;
 if(!is_string($v)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$v,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1])||(int)$m[1]<1000)throw new DomainException('Informe datas válidas.');
 return $v;
}
function demandId(mixed $v): int {
 if(!is_int($v)&&!is_string($v))throw new DomainException('Registro inválido.');
 $n=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if($n===false)throw new DomainException('Registro inválido.');
 return $n;
}
function demandScope(array $u): array {
 return match($u['role_code']){
 'admin','diretor'=>['1=1',[]],
 'secretario'=>["d.state IN ('review','revision','approved','scheduled','published','finished')",[]],
 'social_media'=>["d.state IN ('approved','scheduled','published','finished')",[]],
 'recepcao'=>['d.creator_id=?',[(int)$u['id']]],
 'influencer'=>["d.state NOT IN ('received','planning') AND EXISTS(SELECT 1 FROM equipes_demanda t WHERE t.demand_id=d.id AND t.user_id=?)",[(int)$u['id']]],
 'editor_video'=>["d.state NOT IN ('received','planning') AND d.editor_id=?",[(int)$u['id']]],
 default=>['1=0',[]]};
}
function demandReader(string $role): bool {return in_array($role,['admin','diretor','recepcao','influencer','editor_video','secretario','social_media'],true);}
function demandActionAllowed(string $role,string $action,string $state=''): bool {
 return match($action){
 'request'=>$role==='recepcao',
 'office'=>$role==='recepcao'&&!in_array($state,['finished','cancelled'],true),
 'triage'=>$role==='admin'&&$state==='received',
 'plan'=>$role==='admin'&&$state==='planning',
 'cancel'=>$role==='admin'&&in_array($state,['received','planning'],true),
 'availability','availability-remove'=>$role==='admin',
 default=>false};
}
function requestValues(array $p): array {
 $origin=demandText($p,'origin',40);
 if(!in_array($origin,DEMAND_ORIGINS,true))throw new DomainException('Origem inválida.');
 $office=$p['has_office']??null;if(!in_array($office,['0','1'],true))throw new DomainException('Informe se há ofício.');
 $key=demandText($p,'request_key',32);
 if(!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Formulário inválido. Reabra a solicitação.');
 return ['key'=>$key,'title'=>demandText($p,'title',180),'org'=>demandText($p,'org',180),'requester'=>demandText($p,'requester',150),'description'=>demandText($p,'description',12000),'origin'=>$origin,'has_office'=>(int)$office,'office_ref'=>$office==='1'?demandText($p,'office_ref',120,false):'','desired_date'=>demandDate($p['desired_date']??null,false),'place'=>demandText($p,'place',200,false)];
}
function planValues(array $p,array $eligible): array {
 $raw=$p['team']??null;if(!is_array($raw)||count($raw)>500)throw new DomainException('Seleção de equipe inválida.');
 $team=array_values(array_unique(array_map('demandId',$raw)));sort($team,SORT_NUMERIC);
 if(count($team)<4)throw new DomainException('Selecione ao menos quatro integrantes distintos.');
 foreach($team as $id)if(!isset($eligible[$id])||!in_array($eligible[$id],['influencer','editor_video'],true))throw new DomainException('Selecione somente profissionais ativos de captação e edição.');
 $lead=demandId($p['lead']??null);$editor=demandId($p['editor']??null);
 if(!in_array($lead,$team,true)||!in_array($editor,$team,true)||$eligible[$lead]!=='influencer'||$eligible[$editor]!=='editor_video')throw new DomainException('Líder da captação e editor responsável devem integrar a equipe com funções corretas.');
 $shoot=demandDate($p['shoot']??null);$edit=demandDate($p['edit_due']??null);$review=demandDate($p['review_due']??null);$deadline=demandDate($p['deadline']??null);
 if(!($shoot<=$edit&&$edit<=$review&&$review<=$deadline))throw new DomainException('Confira a sequência dos prazos.');
 $priority=$p['priority']??'';if(!in_array($priority,['Normal','Urgente'],true))throw new DomainException('Prioridade inválida.');
 return ['team'=>$team,'lead'=>$lead,'editor'=>$editor,'shoot'=>$shoot,'edit_due'=>$edit,'review_due'=>$review,'deadline'=>$deadline,'brief'=>demandText($p,'brief',12000),'scenes'=>demandText($p,'scenes',8000,false),'place'=>demandText($p,'place',200,false),'priority'=>$priority];
}
function demandDeadline(array $d): ?string {
 return match($d['state']){
 'received','planning'=>$d['desired_date'],
 'capture'=>$d['shoot'],
 'delivered','editing','revision'=>$d['edit_due'],
 'review'=>$d['review_due'],
 'approved','scheduled'=>$d['deadline'],
 default=>null};
}
