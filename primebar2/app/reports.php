<?php
declare(strict_types=1);
// A single report model serves the screen, Excel and PDF. All monetary values are in reais in this model.
function report_document(array $r,array $u,array $d):array {
    allow($u,['ESTOQUE','CAIXA']);
    $stock=admin($u)||$u['role']==='ESTOQUE';$cash=admin($u)||$u['role']==='CAIXA';
    $start=date_arg($d['start']??date('Y-m-d'));$end=date_arg($d['end']??$start);
    $station=$u['role']==='CAIXA'?(int)$u['station_id']:num($d['station']??0,0,2);
    $scope=$d['scope']??'all';if(!$cash)$station=0;if(!is_string($scope)||!in_array($scope,['all','stock','sales','cash'],true))fail('Tipo de relatório inválido.');
    if(($scope==='stock'&&!$stock)||(in_array($scope,['sales','cash'],true)&&!$cash))fail('Acesso não autorizado.');
    $st=fn($v)=> (int)$v===1?'Bar':'Boate';$dt=fn($v)=>$v?date('d/m/Y H:i',strtotime((string)$v)):'—';
    $money=fn($v)=>(int)$v/100;
    $method=fn($v)=>['DINHEIRO'=>'Dinheiro','PIX'=>'PIX','DEBITO'=>'Cartão de débito','CREDITO'=>'Cartão de crédito'][$v]??$v;
    $kind=fn($v)=>['ENTRADA'=>'Entrada','PERDA'=>'Perda','AJUSTE'=>'Ajuste','VENDA'=>'Venda','ESTORNO'=>'Estorno'][$v]??$v;
    $sections=[];$ind=[];
    $add=function($name,$title,$note,$cols,$rows)use(&$sections){$sections[]=['name'=>$name,'title'=>$title,'note'=>$note,'columns'=>array_map(fn($c)=>['label'=>$c[0],'type'=>$c[1],'width'=>$c[2]],$cols),'rows'=>$rows];};
    if($stock&&in_array($scope,['all','stock'],true)){
        $value=0;$units=0;$low=0;$entries=0;$losses=0;$sold=0;$reversed=0;$rows=[];
        foreach($r['stock'] as $p){$v=(int)$p['stock']*(int)$p['cost_cents'];$value+=$v;$units+=(int)$p['stock'];$isLow=(int)$p['active']===1&&(int)$p['stock']<=(int)$p['min_stock'];$low+=(int)$isLow;$entries+=(int)$p['entries'];$losses+=(int)$p['losses'];$sold+=(int)$p['sold'];$reversed+=(int)$p['reversed'];$rows[]=[(string)$p['name'],(string)$p['category'],(int)$p['stock'],(int)$p['min_stock'],(int)$p['entries'],(int)$p['losses'],(int)$p['sold'],(int)$p['reversed'],(int)$p['adjustments'],$money($v),(int)$p['active']===0?'Inativo':($isLow?'Estoque baixo':'Normal')];}
        $ind[]=['Estoque a custo',$money($value),'money','Posição atual · ambos os caixas'];$ind[]=['Unidades disponíveis',$units,'int','Posição atual'];$ind[]=['Produtos com estoque baixo',$low,'int','Somente produtos ativos'];$ind[]=['Entradas no período',$entries,'int','Unidades'];$ind[]=['Perdas no período',$losses,'int','Unidades'];$ind[]=['Unidades vendidas (líquidas)',$sold-$reversed,'int','Vendas menos estornos registrados no período'];
        $add('Estoque','Posição de estoque','Saldo e custo atuais; entradas, perdas, vendas, estornos e ajustes no período. Estoque compartilhado, não filtrado por caixa.',[['Produto','text',29],['Categoria','text',16],['Saldo','int',10],['Mínimo','int',10],['Entradas','int',11],['Perdas','int',10],['Vendidos','int',11],['Estornos','int',11],['Ajustes','int',10],['Valor a custo','money',17],['Situação','status',17]],$rows);
        $add('Movimentações','Histórico de movimentações','Movimentações registradas no período em todo o estoque.',[['Data','text',20],['Produto','text',28],['Tipo','status',13],['Quantidade','int',13],['Saldo após','int',12],['Motivo','text',40],['Operador','text',25]],array_map(fn($m)=>[$dt($m['created_at']),(string)$m['product'],$kind($m['kind']),(int)$m['delta'],(int)$m['balance_after'],(string)$m['reason'],(string)$m['operator']],$r['moves']));
    }
    if($cash&&in_array($scope,['all','sales'],true)){
        $total=0;$count=0;$per=[1=>0,2=>0];foreach($r['salesTotals'] as $s){$total+=(int)$s['total'];$count+=(int)$s['count'];$per[(int)$s['station_id']]+=(int)$s['total'];}
        $ind[]=['Vendas pagas',$money($total),'money','Exclui vendas canceladas'];$ind[]=['Quantidade de vendas pagas',$count,'int','Período selecionado'];$ind[]=['Ticket médio',$count?round($total/$count)/100:0,'money','Vendas pagas'];foreach($per as $id=>$v)if(!$station||$station===$id)$ind[]=['Vendas · '.$st($id),$money($v),'money','Vendas pagas'];
        $add('Vendas','Vendas no período','Inclui vendas pagas e canceladas; valores de vendas canceladas não compõem os indicadores.',[['Venda','text',13],['Caixa','text',12],['Data','text',21],['Operador','text',28],['Pagamento','text',23],['Total','money',17],['Situação','status',16]],array_map(fn($s)=>['#'.$s['id'],$st($s['station_id']),$dt($s['created_at']),(string)$s['operator'],$method($s['method']),$money($s['total_cents']),$s['status']==='PAGA'?'Paga':'Cancelada'],$r['sales']));
        $add('Pagamentos','Resumo por forma de pagamento','Somente vendas pagas, agrupadas por caixa e forma de pagamento.',[['Caixa','text',20],['Pagamento','text',30],['Vendas','int',15],['Total','money',22]],array_map(fn($s)=>[$st($s['station_id']),$method($s['method']),(int)$s['count'],$money($s['total'])],$r['salesTotals']));
    }
    if($cash&&in_array($scope,['all','cash'],true)){
        $add('Fechamentos','Turnos e fechamento de caixa','Turnos abertos no período. Valores de conferência disponíveis somente para turnos encerrados.',[['Caixa','text',12],['Abertura','text',20],['Operador','text',24],['Valor inicial','money',15],['Fechamento','text',20],['Esperado','money',15],['Contado','money',15],['Diferença','money',15],['Situação','status',13]],array_map(fn($s)=>[$st($s['station_id']),$dt($s['opened_at']),(string)$s['operator'],$money($s['opening_cents']),$dt($s['closed_at']),$s['closed_at']?$money($s['expected_cents']):null,$s['closed_at']?$money($s['counted_cents']):null,$s['closed_at']?$money((int)$s['counted_cents']-(int)$s['expected_cents']):null,$s['closed_at']?'Fechado':'Aberto'],$r['shifts']));
        $ind[]=['Turnos listados',count($r['shifts']),'int','Turnos abertos no período (até 1.000 registros)'];$ind[]=['Turnos encerrados na lista',count(array_filter($r['shifts'],fn($s)=>!empty($s['closed_at']))),'int','Dentro dos turnos listados'];
    }
    return ['title'=>['all'=>'Relatório gerencial','stock'=>'Relatório de estoque','sales'=>'Relatório de vendas','cash'=>'Relatório de fechamento'][$scope],'period'=>date('d/m/Y',strtotime($start)).' a '.date('d/m/Y',strtotime($end)),'station'=>$station?$st($station):'Bar e Boate','issued'=>date('d/m/Y H:i:s'),'operator'=>(string)$u['name'],'limited'=>(bool)$r['limited'],'indicators'=>$ind,'sections'=>$sections];
}
function report_display(mixed $value,string $type):string {if($value===null)return '—';if($type==='money')return 'R$ '.number_format((float)$value,2,',','.');if($type==='int')return number_format((int)$value,0,',','.');return (string)$value;}
function report_summary_section(array $doc):array {return ['name'=>'Indicadores','title'=>$doc['title'].' — Indicadores','note'=>'Fonte: PrimeGest / MySQL. Consulte as abas ou seções de detalhes.','columns'=>[['label'=>'Indicador','type'=>'text','width'=>37],['label'=>'Valor','type'=>'mixed','width'=>23],['label'=>'Unidade / critério','type'=>'text','width'=>55]],'rows'=>array_map(fn($i)=>[$i[0],$i[1],$i[3]],$doc['indicators']),'mixed'=>array_column($doc['indicators'],2)];}
function report_type(array $section,int $row,int $col):string{return $section['columns'][$col]['type']==='mixed'?($section['mixed'][$row]??'text'):$section['columns'][$col]['type'];}
function report_sections(array $doc):array{return array_merge([report_summary_section($doc)],$doc['sections']);}
function report_status_style(string $s):int{return match($s){'Normal','Paga','Fechado','Entrada','Estorno'=>10,'Estoque baixo','Aberto','Ajuste'=>11,'Cancelada','Perda','Inativo'=>12,default=>0};}
