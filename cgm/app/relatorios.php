<?php
declare(strict_types=1);
/** CGM360: motor XLSX adaptado do Obras360 V6. */
require_once __DIR__.'/modules.php';
function rpt_lower(string $s): string { return function_exists('mb_strtolower') ? mb_strtolower($s,'UTF-8') : strtolower($s); }
function rpt_cut(string $s, int $max): string { return function_exists('mb_substr') ? mb_substr($s,0,$max,'UTF-8') : substr($s,0,$max); }
function rpt_contains(string $s,string $part): bool {
    if ($part==='') return true;
    return function_exists('mb_strpos') ? mb_strpos($s,$part,0,'UTF-8') !== false : strpos($s,$part)!==false;
}
function rpt_text(mixed $value): string {
    if (is_bool($value)) return $value ? 'Sim' : 'Não';
    if ($value === null || $value === '') return '—';
    if (is_array($value) || is_object($value)) return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '—';
    return (string)$value;
}
function rpt_html(mixed $value): string { return htmlspecialchars(rpt_text($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function rpt_currency(mixed $value): string { return 'R$ ' . number_format((float)$value, 2, ',', '.'); }
function rpt_num(mixed $value, int $dec = 0): string { return number_format((float)$value, $dec, ',', '.'); }
function rpt_date(string $date): string {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $date, $m)) return $date ?: '—';
    return $m[3] . '/' . $m[2] . '/' . $m[1];
}
function rpt_filename(string $module,string $extension): string {
    return 'CGM360_'.preg_replace('/[^a-z0-9_-]/','',strtolower($module)).'_'.date('Ymd_His').'.'.$extension;
}
function rpt_xml(string $value): string {
    // Caracteres válidos XML 1.0; não permitir elementos ou fórmulas executáveis.
    $value=preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u','',$value) ?? '';
    return htmlspecialchars($value,ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE,'UTF-8');
}
/**
 * XLSX Office Open XML: planilha principal legível, indicadores e todos os campos.
 * O XML segue a ordem exigida pelo Excel (autoFilter ANTES de mergeCells).
 * Não depende de Composer, ZipArchive ou bibliotecas de servidor.
 */
function rpt_xlsx_col(int $number): string {
    $s='';for($i=$number+1;$i>0;$i=intdiv($i-1,26))$s=chr(65+($i-1)%26).$s;
    return $s;
}
/** ZIP básico padrão (STORE) para ambientes PHP que não possuem ZipArchive. */
function rpt_zip(array $files): string {
    if (class_exists('ZipArchive')) {
        $tmp=tempnam(sys_get_temp_dir(),'cgm_xlsx_');
        if($tmp===false)throw new RuntimeException('Não foi possível preparar a planilha.');
        $zip=new ZipArchive();
        if($zip->open($tmp,ZipArchive::OVERWRITE)!==true){@unlink($tmp);throw new RuntimeException('Não foi possível preparar o arquivo Excel.');}
        foreach($files as $name=>$content)$zip->addFromString($name,$content);
        $zip->close();$res=file_get_contents($tmp);@unlink($tmp);
        if($res===false)throw new RuntimeException('Não foi possível concluir a planilha.');
        return $res;
    }
    $out='';$central='';$offset=0;$count=0;
    foreach($files as $name=>$value){
        $length=strlen($value);$nameLength=strlen($name);$crc=(int)sprintf('%u',crc32($value));
        $local=pack('VvvvvvVVVvv',0x04034b50,20,0,0,0,0,$crc,$length,$length,$nameLength,0).$name;
        $out.=$local.$value;
        $central.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,0,0,0,$crc,$length,$length,$nameLength,0,0,0,0,0,$offset).$name;
        $offset+=strlen($local)+$length;$count++;
    }
    $out.=$central.pack('VvvvvVVv',0x06054b50,0,0,$count,$count,strlen($central),$offset,0);
    return $out;
}
function rpt_xlsx_styles(): string {
    // Visual discreto, elevado contraste e fontes amplas; sem blocos escuros enormes.
    // Tipografia compacta exclusiva do Excel; a impressão A4 mantém fonte maior.
    $fonts=[
        '<font><sz val="10"/><name val="Aptos"/><color rgb="FF263952"/></font>',
        '<font><b/><sz val="10"/><name val="Aptos"/><color rgb="FF23478F"/></font>',
        '<font><b/><sz val="16"/><name val="Aptos Display"/><color rgb="FF142851"/></font>',
        '<font><sz val="9"/><name val="Aptos"/><color rgb="FF526875"/></font>',
        '<font><b/><sz val="10"/><name val="Aptos"/><color rgb="FF142851"/></font>',
        '<font><b/><sz val="10"/><name val="Aptos"/><color rgb="FF23478F"/></font>',
        '<font><b/><sz val="15"/><name val="Aptos Display"/><color rgb="FF142851"/></font>',
        '<font><b/><sz val="10"/><name val="Aptos"/><color rgb="FF206C52"/></font>',
        '<font><b/><sz val="10"/><name val="Aptos"/><color rgb="FF9B5B24"/></font>',
        '<font><sz val="9"/><name val="Aptos"/><color rgb="FF516A75"/></font>',
    ];
    $fills=[
        '<fill><patternFill patternType="none"/></fill>',
        '<fill><patternFill patternType="gray125"/></fill>',
    ];
    foreach(['FFEDF1F8','FFE3EAF6','FFFFFFFF','FFF5F7FB','FFFFF6E9','FFEAF5EF','FFFFF3E8'] as $fill){
        $fills[]='<fill><patternFill patternType="solid"><fgColor rgb="'.$fill.'"/><bgColor indexed="64"/></patternFill></fill>';
    }
    $borders=[
        '<border><left/><right/><top/><bottom/><diagonal/></border>',
        '<border><left/><right/><top style="hair"><color rgb="FFDCE3EE"/></top><bottom style="hair"><color rgb="FFDCE3EE"/></bottom><diagonal/></border>',
        '<border><left/><right/><top/><bottom style="thin"><color rgb="FFB9C8DF"/></bottom><diagonal/></border>',
        // Grade sutil e completa, usada em todas as células da tabela de dados.
        '<border><left style="thin"><color rgb="FFD5DFEE"/></left><right style="thin"><color rgb="FFD5DFEE"/></right><top style="thin"><color rgb="FFD5DFEE"/></top><bottom style="thin"><color rgb="FFD5DFEE"/></bottom><diagonal/></border>',
        '<border><left style="thin"><color rgb="FFB5C5DF"/></left><right style="thin"><color rgb="FFB5C5DF"/></right><top style="thin"><color rgb="FFB5C5DF"/></top><bottom style="thin"><color rgb="FFB5C5DF"/></bottom><diagonal/></border>',
    ];
    // Font, preenchimento, borda, número. Índices públicos usados pelo gerador.
    $styles=[
        [0,0,0,0],     // 0 padrão
        [1,2,4,0],     // 1 instituição: borda completa e alinhamento central
        [2,4,4,0],     // 2 título do relatório, com borda
        [3,4,3,0],     // 3 metadados, grade discreta
        [4,2,4,0],     // 4 seção, com grade completa
        [5,3,4,0],     // 5 título de coluna: contorno completo
        [0,4,3,0],     // 6 linha branca: bordas em todos os lados
        [0,5,3,0],     // 7 linha alternada
        [0,4,3,2],     // 8 decimal branco
        [0,5,3,2],     // 9 decimal alternado
        [0,4,3,164],   // 10 moeda
        [0,5,3,164],   // 11 moeda alternada
        [0,4,3,165],   // 12 percentual
        [0,5,3,165],   // 13 percentual alternado
        [9,3,0,0],     // 14 legenda indicador
        [6,3,0,0],     // 15 número indicador
        [3,4,3,0],     // 16 nota com borda sutil
        [4,4,0,0],     // 17 negrito simples
        [7,7,3,0],     // 18 situação positiva
        [8,8,3,0],     // 19 situação atenção
        [4,5,3,0],     // 20 situação neutra
        [5,4,4,0],     // 21 título secundário com borda
        [0,4,3,1],     // 22 inteiro
        [0,5,3,1],     // 23 inteiro alternado
        [8,6,3,0],     // 24 alerta informativo com borda
    ];
    $xfs='';
    foreach($styles as [$fontId,$fillId,$borderId,$formatId]){
        // Todas as abas: centralização horizontal e vertical em cabeçalhos e dados.
        // Borda aplica-se a todas as células das tabelas e aos cabeçalhos institucionais.
        $xfs.='<xf numFmtId="'.$formatId.'" fontId="'.$fontId.'" fillId="'.$fillId.'" borderId="'.$borderId.'" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"'.($formatId?' applyNumberFormat="1"':'').'><alignment horizontal="center" vertical="center" wrapText="1"/></xf>';
    }
    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
      .'<numFmts count="3"><numFmt numFmtId="164" formatCode="&quot;R$&quot; #,##0.00"/><numFmt numFmtId="165" formatCode="0%"/><numFmt numFmtId="166" formatCode="0.0000"/></numFmts>'
      .'<fonts count="'.count($fonts).'">'.implode('',$fonts).'</fonts>'
      .'<fills count="'.count($fills).'">'.implode('',$fills).'</fills>'
      .'<borders count="'.count($borders).'">'.implode('',$borders).'</borders>'
      .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
      .'<cellXfs count="'.count($styles).'">'.$xfs.'</cellXfs>'
      .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
      .'</styleSheet>';
}
/** @return array{v:mixed,s:int,n?:bool} */
function rpt_xlsx_item(mixed $value,int $style=6,bool $numeric=false): array {
    return ['v'=>$value,'s'=>$style,'n'=>$numeric];
}
function rpt_excel_text(string $value): string {
    // Excel limite 32767 unidades UTF-16 por célula; deixe indicação quando excedido.
    if(strlen($value)<=32767)return $value;
    if(!function_exists('iconv'))return preg_replace('/^(.{0,16000}).*$/us','$1 [texto excede o limite do Excel; consulte o registro no sistema]',$value)??$value;
    $utf16=iconv('UTF-8','UTF-16LE',$value);
    if($utf16===false||strlen($utf16)<=65534)return $value;
    $part=substr($utf16,0,65000);$last=unpack('v',substr($part,-2))[1];
    if($last>=0xD800&&$last<=0xDBFF)$part=substr($part,0,-2);
    return (iconv('UTF-16LE','UTF-8',$part)?:'').' [texto excede o limite do Excel; consulte o registro no sistema]';
}
function rpt_xlsx_cell(int $col,int $row,array $item): string {
    $ref=rpt_xlsx_col($col).$row;
    $style=(int)($item['s']??0);
    $value=$item['v']??'';
    if (!empty($item['n']) && is_numeric($value) && is_finite((float)$value)) {
        return '<c r="'.$ref.'" s="'.$style.'" t="n"><v>'.rpt_xml((string)(0+$value)).'</v></c>';
    }
    // Sempre texto para conteúdo do usuário: Excel não executa como fórmula.
    return '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.rpt_xml(rpt_excel_text((string)$value)).'</t></is></c>';
}
/**
 * @param array<int,array<int,array>> $rows linhas 1-based com células 0-based
 * @param array<int,int|float> $widths larguras 1-based
 */
function rpt_xlsx_sheet(array $rows,array $widths,array $merges=[],string $filter='',int $freeze=0,array $rowHeights=[]): string {
    $lastRow=max(1,(int)max(array_keys($rows)));
    $lastCol=rpt_xlsx_col(count($widths)-1);
    $xml='<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        .'<dimension ref="A1:'.$lastCol.$lastRow.'"/>'
        .'<sheetViews><sheetView showGridLines="0" workbookViewId="0">';
    if ($freeze>0) $xml.='<pane ySplit="'.$freeze.'" topLeftCell="A'.($freeze+1).'" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A'.($freeze+1).'" sqref="A'.($freeze+1).'"/>';
    $xml.='</sheetView></sheetViews><sheetFormatPr defaultRowHeight="25"/><cols>';
    foreach($widths as $index=>$width)$xml.='<col min="'.($index+1).'" max="'.($index+1).'" width="'.(float)$width.'" customWidth="1"/>';
    $xml.='</cols><sheetData>';
    ksort($rows);
    foreach($rows as $r=>$cells){
        $height=$rowHeights[$r]??($r===1?28:($r===2?34:($r===7?34:26)));
        $xml.='<row r="'.$r.'" ht="'.(float)$height.'" customHeight="1">';
        ksort($cells);
        foreach($cells as $col=>$item)$xml.=rpt_xlsx_cell((int)$col,(int)$r,$item);
        $xml.='</row>';
    }
    $xml.='</sheetData>';
    // Ordem exigida pelo Excel: autoFilter antes de mergeCells.
    if ($filter!=='')$xml.='<autoFilter ref="'.rpt_xml($filter).'"/>';
    if ($merges){$xml.='<mergeCells count="'.count($merges).'">';foreach($merges as $range)$xml.='<mergeCell ref="'.rpt_xml($range).'"/>';$xml.='</mergeCells>';}
    $xml.='<printOptions gridLines="0"/><pageMargins left="0.4" right="0.4" top="0.6" bottom="0.6" header="0.25" footer="0.25"/>'
        .'<pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/>'
        .'</worksheet>';
    return $xml;
}
function rpt_xlsx_numeric_kind(string $field,mixed $value): string {
    if (!is_numeric($value) || $value==='' || $value===null) return '';
    if (in_array($field,['value','budget','committed','settled','paid'],true)) return 'money';
    if ($field==='progresso')return 'progress';
    if (in_array($field,['items','prob','impact'],true))return 'number';
    return '';
}
function rpt_xlsx_bytes(array $dataset): string {
    $short = rpt_columns($dataset['module'],false);
    $extended = rpt_columns($dataset['module'],true);
    $set=static function(array &$rows,int $r,int $c,mixed $v,int $style=6,bool $numeric=false): void {
        $rows[$r][$c]=rpt_xlsx_item($v,$style,$numeric);
    };
    $user=$dataset['user']['name']??$dataset['user']['username']??'Usuário';
    $date=date('d/m/Y H:i');
    $filter=rpt_filters_text($dataset['filters']);
    $title=rpt_module_title($dataset['module']);
    $brand='PREFEITURA MUNICIPAL DE COARI  /  CGM360';
    $metadata='Emitido em '.$date.'   •   Responsável: '.$user.'   •   Total: '.$dataset['total'].' registro(s)';
    $baseNote='Fonte: CGM360 / MySQL    •    Consulte a aba Indicadores para o resumo da seleção.';
    if($dataset['environment']!=='producao') $baseNote.='    •    Ambiente de testes.';
    // A primeira aba abre diretamente a tabela principal, sem espaços enormes.
    $buildData=static function(array $columns,bool $isExtended) use ($dataset,$set,$brand,$metadata,$title,$filter,$baseNote): string {
        if(!$columns)$columns=[['id','Código']];
        $data=[];$widths=[];$rowHeights=[];
        $end=rpt_xlsx_col(count($columns)-1);
        // Mesmo contorno em toda a largura, inclusive células dentro de mesclas.
        // O título ocupa no máximo as seis primeiras colunas (visível sem rolagem lateral).
        $headSpan=min(6,count($columns));
        $headerRows=[
            1=>[$brand,1],
            2=>[$title.($isExtended?' — todos os campos':''),2],
            3=>[$metadata,3],
            4=>['Filtros: '.$filter,3],
            5=>[$baseNote,16],
        ];
        foreach($headerRows as $hr=>[$label,$style]){
            for($hc=0;$hc<count($columns);$hc++)$set($data,$hr,$hc,$hc===0?$label:'',$style);
        }
        $rowHeights=[1=>32,2=>40,3=>29,4=>29,5=>34,7=>37];
        foreach($columns as $j=>$column){
            [$key,$label]=$column;
            $set($data,7,$j,(string)$label,5);
            $widths[]=match((string)$key){
                'id','code','username'=>21,
                'title','subject'=>47,
                'name','notes','ach0','ach1','ach2','ach3','description','attachments'=>46,
                'org','person','model','action','module'=>33,
                'email'=>38,
                'status','situacao','role','prioridade','tipo','condicao'=>25,
                'contrato'=>30,
                'date','due','created_at'=>23,
                'value','budget','committed','settled','paid','items','prob','impact'=>20,
                default=>max(19,min(36,strlen((string)$label)+9))
            };
        }
        $r=8;
        foreach($dataset['rows'] as $record){
            $maxLength=0;
            foreach($columns as $j=>[$key]){
                $value=$record[$key]??'';
                $kind=rpt_xlsx_numeric_kind((string)$key,$value);
                $white=$r%2===0;
                if($kind==='money')$set($data,$r,$j,(float)$value,$white?10:11,true);
                elseif($kind==='progress')$set($data,$r,$j,(float)$value/100,$white?12:13,true);
                elseif($kind==='number')$set($data,$r,$j,(float)$value,$white?8:9,true);
                else {
                    $txt=$value===''||$value===null?'—':rpt_display_value((string)$key,$value);
                    $style=$white?6:7;
                    if(in_array((string)$key,['status','active_label'],true)){
                        $lower=rpt_lower((string)$txt);
                        if(rpt_contains($lower,'conclu') || rpt_contains($lower,'finaliz') || $lower==='ativo' || $lower==='normal')$style=18;
                        elseif(rpt_contains($lower,'abert') || rpt_contains($lower,'atras') || rpt_contains($lower,'penden'))$style=19;
                        else $style=20;
                    }
                    $set($data,$r,$j,$txt,$style);
                    $maxLength=max($maxLength,strlen((string)$txt));
                }
            }
            $rowHeights[$r]=min(250,max(27,(int)ceil($maxLength/40)*15));
            $r++;
        }
        if($dataset['total']===0){foreach($columns as $j=>$c)$set($data,8,$j,$j===0?'Nenhum registro encontrado.':'',16);$rowHeights[8]=35;}
        $headEnd=rpt_xlsx_col($headSpan-1);
        $merges=$headSpan>1?['A1:'.$headEnd.'1','A2:'.$headEnd.'2','A3:'.$headEnd.'3','A4:'.$headEnd.'4','A5:'.$headEnd.'5']:[];
        $filterRange=$dataset['total']>0?'A7:'.$end.($r-1):'';
        return rpt_xlsx_sheet($data,$widths,$merges,$filterRange,7,$rowHeights);
    };
    $sheetOne=$buildData($short,false);
    // Segunda aba (Indicadores): desenho tabular limpo, sem mesclas dentro das tabelas.
    // Três colunas fixas tornam a leitura mais simples e os contornos uniformes.
    $summary=[];
    $summaryMerges=[];
    $summaryWidths=[40,24,40];
    $section=static function(int $row,string $text,int $style=4) use (&$summary,&$summaryMerges,$set): void {
        for($i=0;$i<3;$i++)$set($summary,$row,$i,$i===0?$text:'',$style);
        $summaryMerges[]='A'.$row.':C'.$row;
    };
    $section(1,$brand,1);
    $section(2,'Resumo gerencial — '.$title,2);
    $section(3,$metadata,3);
    $section(4,'Filtros: '.$filter,3);
    $section(6,'INDICADORES DA SELEÇÃO',4);
    foreach(['INDICADOR','VALOR','REFERÊNCIA'] as $i=>$text)$set($summary,7,$i,$text,5);
    $kpis=[
        ['Registros selecionados',(int)$dataset['total'],'Total conforme filtros','int'],
        ['Situações identificadas',count($dataset['status']),'Categorias diferentes','int'],
    ];
    foreach($dataset['money'] as $label=>$amount)$kpis[]=[$label,$amount,'Soma dos valores selecionados','money'];
    $summaryHeights=[1=>32,2=>40,3=>30,4=>30,6=>30,7=>35];
    $line=8;
    foreach($kpis as [$label,$value,$context,$kind]){
        $shade=($line%2===0);
        $set($summary,$line,0,$label,$shade?6:7);
        $numberStyle=match($kind){'money'=>$shade?10:11,'percent'=>$shade?12:13,default=>$shade?22:23};
        $set($summary,$line,1,$value,$numberStyle,true);
        $set($summary,$line,2,$context,$shade?6:7);
        $summaryHeights[$line]=32;
        $line++;
    }
    $line++;$section($line,'DISTRIBUIÇÃO POR SITUAÇÃO',4);$summaryHeights[$line++]=30;
    foreach(['SITUAÇÃO','QUANTIDADE','PARTICIPAÇÃO'] as $i=>$text)$set($summary,$line,$i,$text,5);
    $summaryHeights[$line++]=35;
    foreach($dataset['status'] as $state=>$qty){
        $shade=($line%2===0);
        $set($summary,$line,0,(string)$state,$shade?6:7);
        $set($summary,$line,1,(int)$qty,$shade?22:23,true);
        $set($summary,$line,2,$dataset['total']?(float)$qty/$dataset['total']:0,$shade?12:13,true);
        $summaryHeights[$line]=31;
        $line++;
    }
    if(!$dataset['status']){
        $section($line,'Nenhuma situação informada nos registros selecionados.',16);
        $summaryHeights[$line]=34;
        $line++;
    }
    $noteRow=$line+2;
    $section($noteRow,'NOTAS DE LEITURA',4);
    $section($noteRow+1,'Dados extraídos do MySQL na emissão. Consulte a aba Registros.',16);
    if($dataset['environment']!=='producao') $section($noteRow+2,'ATENÇÃO: ambiente de testes. Não utilizar como documento oficial.',24);
    $summaryHeights[$noteRow]=30;$summaryHeights[$noteRow+1]=31;
    if($dataset['environment']!=='producao')$summaryHeights[$noteRow+2]=32;
    $sheetTwo=rpt_xlsx_sheet($summary,$summaryWidths,$summaryMerges,'',7,$summaryHeights);
    // Terceira aba conserva todos os campos sem sobrecarregar a leitura inicial.
    $sheetThree=$buildData($extended,true);
    $types='<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
      .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
      .'<Default Extension="xml" ContentType="application/xml"/>'
      .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
      .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
      .'<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
      .'<Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
      .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
      .'</Types>';
    $files=[
        '[Content_Types].xml'=>$types,
        '_rels/.rels'=>'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml'=>'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><bookViews><workbookView activeTab="0"/></bookViews><sheets><sheet name="Registros" sheetId="1" r:id="rId1"/><sheet name="Indicadores" sheetId="2" r:id="rId2"/><sheet name="Dados completos" sheetId="3" r:id="rId3"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels'=>'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/><Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
        'xl/styles.xml'=>rpt_xlsx_styles(),
        'xl/worksheets/sheet1.xml'=>$sheetOne,
        'xl/worksheets/sheet2.xml'=>$sheetTwo,
        'xl/worksheets/sheet3.xml'=>$sheetThree,
    ];
    return rpt_zip($files);
}
function rpt_download_xlsx(array $dataset): never {
    $content=rpt_xlsx_bytes($dataset);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="'.rpt_filename($dataset['module'],'xlsx').'"');
    header('Content-Length: '.strlen($content));
    header('X-Content-Type-Options: nosniff');
    echo $content;exit;
}

/** Colunas explícitas do cadastro: nunca exportar hashes, tokens ou metadados privados. */
function rpt_columns(string $module,bool $extended): array {
    $p=schema()['PAGES'][$module]??throw new HttpError('Módulo inválido.',400);
    $cols=array_map(fn($c)=>[$c['key'],$c['label']],$p['columns']);
    if($extended){
        if(!in_array($module,['perfis','logs'],true))$cols[]=['notes','Observações'];
        if($module==='achados')foreach(['Critério','Causa','Consequência','Recomendação'] as $i=>$label)$cols[]=['ach'.$i,$label];
        if(!in_array($module,['usuarios','perfis','logs'],true)){
            $cols[]=['created_at','Data de cadastro'];$cols[]=['attachments','Anexos (nomes)'];
            if(!empty($p['check']))$cols[]=['check_summary','Checklist (respostas)'];
            $cols[]=['history_summary','Histórico de movimentações'];
        }
    }
    return $cols;
}
function rpt_module_title(string $m): string {return schema()['PAGES'][$m]['title'];}
function rpt_display_value(string $key,mixed $value): string {
    if($value===null||$value==='')return '—';
    if(in_array($key,['value','budget','committed','settled','paid'],true)&&is_numeric($value))return rpt_currency($value);
    if(in_array($key,['date','due','created_at'],true)&&is_scalar($value))return rpt_date((string)$value).(strlen((string)$value)>10?substr((string)$value,10):'');
    if(is_array($value)&&$key==='attachments')return implode('; ',array_map('rpt_text',$value));
    return rpt_text($value);
}
function rpt_filters_text(array $filters): string {
    $labels=['query'=>'Pesquisa','status'=>'Situação','tab'=>'Aba','org'=>'Secretaria','from'=>'De','to'=>'Até','record'=>'Registro'];$parts=[];
    foreach($labels as $key=>$label)if(($filters[$key]??'')!=='')$parts[]=$label.': '.(in_array($key,['from','to'],true)?rpt_date($filters[$key]):$filters[$key]);
    return $parts?implode(' | ',$parts):'Todos os registros disponíveis';
}
function rpt_request_filters(array $post): array {
    $filters=[];foreach(['query','status','tab','org','from','to','record'] as $key){
        $v=$post[$key]??'';if(!is_string($v)||strlen($v)>2000)throw new HttpError('Filtro inválido.',400);
        if(in_array($key,['from','to'],true)&&$v!==''){
            if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)||!checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4)))throw new HttpError('Data inválida.',400);
        }
        $filters[$key]=$v;
    }
    if($filters['from']!==''&&$filters['to']!==''&&$filters['from']>$filters['to'])throw new HttpError('A data inicial deve ser anterior à final.',400);
    return $filters;
}
function rpt_normalize(string $v): string {
    // A mesma busca sem acentos da listagem, sem depender de mbstring/intl.
    $v=strtr($v,['À'=>'a','Á'=>'a','Â'=>'a','Ã'=>'a','Ä'=>'a','à'=>'a','á'=>'a','â'=>'a','ã'=>'a','ä'=>'a','É'=>'e','Ê'=>'e','È'=>'e','Ë'=>'e','é'=>'e','ê'=>'e','è'=>'e','ë'=>'e','Í'=>'i','Ì'=>'i','Î'=>'i','Ï'=>'i','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','Ó'=>'o','Ô'=>'o','Õ'=>'o','Ò'=>'o','Ö'=>'o','ó'=>'o','ô'=>'o','õ'=>'o','ò'=>'o','ö'=>'o','Ú'=>'u','Ù'=>'u','Û'=>'u','Ü'=>'u','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','Ç'=>'c','ç'=>'c','Ñ'=>'n','ñ'=>'n']);
    return rpt_lower(preg_replace('/[\x{0300}-\x{036f}]/u','',$v)??$v);
}
function rpt_search_value(mixed $v): string {
    if(is_array($v)){
        if(!array_is_list($v))return '[object Object]';
        return implode(',',array_map('rpt_search_value',$v));
    }
    if(is_bool($v))return $v?'true':'false';return $v===null?'null':(string)$v;
}
function rpt_filter_rows(array $rows,array $filters): array {
    $query=rpt_normalize($filters['query']);
    return array_values(array_filter($rows,static function($r)use($filters,$query){
        foreach(['status'=>'status','tab'=>'status','org'=>'org','record'=>'id'] as $key=>$field)if($filters[$key]!==''&&($r[$field]??'')!==$filters[$key])return false;
        if($query!==''){$found=false;foreach($r as $v)if(str_contains(rpt_normalize(rpt_search_value($v)),$query)){$found=true;break;}if(!$found)return false;}
        if($filters['from']!==''||$filters['to']!==''){
            $date=($r['due']??'')?: (($r['date']??'')?:($r['created_at']??''));$date=substr((string)$date,0,10);
            if($date===''||($filters['from']!==''&&$date<$filters['from'])||($filters['to']!==''&&$date>$filters['to']))return false;
        }return true;
    }));
}
function rpt_load_rows(array $c,string $m): array {
    if(!isset(schema()['PAGES'][$m])||!may_read($c,$m))throw new HttpError('Acesso restrito ao relatório.',403);
    if(in_array($m,['usuarios','perfis','logs'],true)){
        if(!is_support($c))throw new HttpError('Acesso restrito.',403);
        return match($m){'usuarios'=>user_rows(),'logs'=>log_rows(),'perfis'=>db()->query("SELECT CONCAT('PER-',role_key) AS id,name,scope,description,status FROM cgm_profiles ORDER BY role_key")->fetchAll()};
    }
    $st=db()->prepare('SELECT * FROM records WHERE module=? AND deleted_at IS NULL ORDER BY id DESC');$st->execute([$m]);$rows=[];
    foreach($st->fetchAll() as $r){$v=decode_record($r);if(row_visible($c,$v))$rows[]=with_attachments($r,$v);}
    return $rows;
}
/** Pure assembly: selection comes exclusively from authenticated DB rows. */
function rpt_dataset(string $m,array $rows,array $filters,array $u,string $environment,array $items=[]): array {
    $p=schema()['PAGES'][$m]??throw new HttpError('Módulo inválido.',400);
    $rows=rpt_filter_rows($rows,$filters);$status=[];$money=[];
    foreach($p['columns'] as $col)if($col['type']==='money')$money[$col['label']]=0.0;
    foreach($rows as &$r){
        $state=($r['status']??'')?:'Não informado';$status[$state]=($status[$state]??0)+1;
        foreach($p['columns'] as $col)if($col['type']==='money'&&is_numeric($r[$col['key']]??null))$money[$col['label']]+=(float)$r[$col['key']];
        $r['history_summary']=implode("\n",array_map(fn($h)=>($h['when']??'').' — '.($h['action']??''),$r['history']??[]));
        if(!empty($p['check'])){$lines=[];foreach($items as $item)$lines[]=$item['label'].': '.(($r['checks'][$item['id']]??'')?:'Não conferido');$r['check_summary']=implode("\n",$lines);}
    }unset($r);ksort($status);
    return ['module'=>$m,'rows'=>$rows,'total'=>count($rows),'filters'=>$filters,'user'=>['name'=>$u['name']??'Usuário'],'environment'=>$environment,'status'=>$status,'money'=>$money];
}

/** Impressão independente do painel: todos os registros filtrados, sem menus ou paginação da interface. */
function rpt_print_document(array $d,string $mode='print'): string {
    $title=rpt_module_title($d['module']);$cols=rpt_columns($d['module'],false);$record=$d['filters']['record']!=='';
    $e=static fn($x)=>htmlspecialchars((string)$x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    ob_start(); ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $e($title) ?> | CGM360</title><link rel="stylesheet" href="assets/relatorios.css?v=1.0-rc2.9"><?php if(!$record&&count($cols)>5): ?><style>@page{size:A4 landscape}</style><?php endif; ?><script defer src="assets/relatorios.js?v=1.0-rc2.9"></script></head><body>
<div class="print-tools"><div><strong>CGM360</strong><span>Prévia de impressão</span></div><button id="print-action" type="button">Imprimir / salvar PDF</button></div>
<main class="report-sheet">
<header class="institution"><div class="emblem"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M24 5 40 11v13c0 9-7 15-16 19C15 39 8 33 8 24V11Z" fill="none" stroke="currentColor" stroke-width="2.5"/><path d="m16 24 6 6 11-13" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/></svg></div><div><div class="institution-city">PREFEITURA MUNICIPAL DE COARI</div><div class="institution-name">Controladoria Geral do Município</div><div class="institution-sub">CGM360 · Controle interno e governança</div></div><div class="report-tag"><?= $mode==='minuta'?'MINUTA':($record?'FICHA':'RELATÓRIO') ?></div></header>
<section class="title-block"><div class="kicker"><?= $mode==='minuta'?'Documento para conferência — sem assinatura oficial':($record?'Ficha de acompanhamento':'Relatório de acompanhamento') ?></div><h1><?= $e($title) ?></h1><div class="meta"><div><span>Emissão</span><strong><?= date('d/m/Y H:i') ?></strong></div><div><span>Responsável pela emissão</span><strong><?= $e($d['user']['name']) ?></strong></div><div><span>Registros</span><strong><?= $d['total'] ?></strong></div></div><div class="filters"><b>Seleção:</b> <?= $e(rpt_filters_text($d['filters'])) ?></div></section>
<?php if($d['environment']!=='producao'): ?><p class="notice">Ambiente de testes — não utilizar como documento oficial.</p><?php endif; ?>
<?php if($record&&$d['rows']): $r=$d['rows'][0]; ?>
<section class="section"><h2>Identificação e informações</h2><dl class="detail-grid"><?php foreach(rpt_columns($d['module'],true) as [$key,$label]): if(in_array($key,['notes','history_summary','check_summary','ach0','ach1','ach2','ach3'],true))continue; ?><div><dt><?= $e($label) ?></dt><dd><?= $e(rpt_display_value($key,$r[$key]??'')) ?></dd></div><?php endforeach; ?></dl></section>
<?php foreach(['notes'=>'Observações / conteúdo','ach0'=>'Critério','ach1'=>'Causa','ach2'=>'Consequência','ach3'=>'Recomendação','check_summary'=>'Checklist','history_summary'=>'Histórico de movimentações'] as $key=>$label): if(empty($r[$key]))continue; ?><section class="section"><h2><?= $e($label) ?></h2><div class="record-text"><?= $e($r[$key]) ?></div></section><?php endforeach; ?>
<?php if($mode==='minuta'): ?><p class="notice">Minuta sem assinatura oficial. A emissão deste relatório não certifica nem aprova o documento.</p><?php endif; ?>
<?php else: ?>
<?php if($d['money']): ?><section class="totals"><?php foreach($d['money'] as $label=>$amount): ?><div><span><?= $e($label) ?> — total</span><strong><?= $e(rpt_currency($amount)) ?></strong></div><?php endforeach; ?></section><?php endif; ?>
<section class="section"><h2>Relação de registros</h2><table class="records"><thead><tr><?php foreach($cols as [$key,$label]): ?><th scope="col"><?= $e($label) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach($d['rows'] as $r): ?><tr><?php foreach($cols as [$key]): ?><td><?= $e(rpt_display_value($key,$r[$key]??'')) ?></td><?php endforeach; ?></tr><?php endforeach; ?><?php if(!$d['total']): ?><tr><td colspan="<?= count($cols) ?>">Nenhum registro encontrado para os filtros selecionados.</td></tr><?php endif; ?></tbody></table></section>
<?php endif; ?>
<footer><span>Direitos reservados à Prefeitura Municipal de Coari</span><span>Desenvolvido por Junior Praia, Lucas Correa e Luiz Frota</span></footer></main></body></html>
<?php return (string)ob_get_clean();
}
