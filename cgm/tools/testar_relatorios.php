<?php
// Teste local do gerador com dados sintéticos em memória; não altera banco.
require_once __DIR__.'/../app/relatorios.php';
function check_report(bool $ok,string $reason):void{if(!$ok)throw new RuntimeException($reason);}
$dir=$argv[1]??sys_get_temp_dir().'/cgm360-relatorios-qa';if(!is_dir($dir))mkdir($dir,0700,true);
$n=0;
foreach(schema()['PAGES'] as $m=>$p){
    $rows=[];for($i=1;$i<=12;$i++){
        $r=['id'=>'QA-'.$i,'notes'=>'=1+2 <script>Teste</script>','created_at'=>'2026-12-02 08:00:00','attachments'=>['teste.pdf'],'history'=>[['when'=>'02/12/2026','action'=>'Cadastro']]];
        foreach($p['columns'] as $c){if($c['key']==='id')continue;$r[$c['key']]=match($c['type']){'money'=>1234.56,'number'=>3,'date'=>'2026-12-02','org'=>'Saúde','select'=>$c['key']==='status'?($p['statuses'][0]??'Ativo'):($c['options'][0]??'QA'),'email'=>'qa@example.invalid',default=>'Ação nº '.$i};}
        $rows[]=$r;
    }
    $d=rpt_dataset($m,$rows,rpt_request_filters([]),['name'=>'Usuário QA'],'teste');
    check_report($d['total']===12,'Quantidade incorreta '.$m);
    $xlsx=rpt_xlsx_bytes($d);check_report(substr($xlsx,0,4)==="PK\x03\x04",'XLSX inválido '.$m);file_put_contents($dir.'/'.$m.'.xlsx',$xlsx);
    $html=rpt_print_document($d);check_report(str_contains($html,'PREFEITURA MUNICIPAL DE COARI')&&str_contains($html,'QA-12'),'Impressão incompleta '.$m);
    check_report(!str_contains($html,'OBRAS360'),'Identidade incorreta '.$m);file_put_contents($dir.'/'.$m.'.html',$html);
    $one=rpt_dataset($m,$rows,rpt_request_filters(['record'=>'QA-1']),['name'=>'QA'],'teste');check_report($one['total']===1,'Ficha incorreta '.$m);$detail=rpt_print_document($one);check_report(!str_contains($detail,'<script>Teste</script>'),'HTML não escapado '.$m);file_put_contents($dir.'/'.$m.'-ficha.html',$detail);$n++;
}
$d=rpt_dataset('processos',[['id'=>'1','subject'=>'Aquisição','org'=>'Saúde','status'=>'Rascunho','due'=>'2026-12-02'],['id'=>'2','subject'=>'Aquisição','org'=>'Obras','status'=>'Rascunho','due'=>'2026-12-03']],rpt_request_filters(['query'=>'aquisicao','org'=>'Saúde','status'=>'Rascunho','from'=>'2026-12-02','to'=>'2026-12-02']),['name'=>'QA'],'teste');check_report($d['total']===1&&$d['rows'][0]['id']==='1','Filtro combinado falhou');
$d=rpt_dataset('despesas',[],rpt_request_filters([]),['name'=>'QA'],'teste');file_put_contents($dir.'/vazio.xlsx',rpt_xlsx_bytes($d));
try{rpt_request_filters(['from'=>'2026-02-30']);throw new RuntimeException('Data inválida aceita');}catch(HttpError $e){}
check_report(allowed(['role'=>'suporte','actor_role'=>'suporte'],'despesas')&&!allowed(['role'=>'secretaria','actor_role'=>'secretaria'],'usuarios'),'Permissões incorretas');
echo "$n módulos: XLSX, lista e ficha; filtros, seleção vazia e validação: OK.\n";
