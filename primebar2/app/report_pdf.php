<?php
declare(strict_types=1);
// A4 landscape PDF with embedded drawing commands and standard Helvetica fonts.
function rp_bytes(string $s):string{$s=str_replace(["\r","\n","\t"],' ',$s);if(function_exists('iconv'))return iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$s)?:($s==='0'?'0':'');return preg_replace('/[^\x20-\x7E]/','?',$s);}
function rp_width(string $s,float $size):float{$w=0;foreach(str_split($s) as $c){$w+=str_contains('ilI.,:;!|\' `',$c)?0.29:(str_contains('MW@%mw',$c)?0.88:(ctype_upper($c)?0.70:0.57));}return $w*$size;}
function rp_wrap(string $s,float $width,float $size):array{$s=rp_bytes($s);if($s==='')return [''];$out=[];$line='';foreach(explode(' ',$s) as $word){if($line!==''&&rp_width($line.' '.$word,$size)>$width){$out[]=$line;$line='';}while(rp_width($word,$size)>$width&&strlen($word)>1){$chunk='';while($word!==''&&rp_width($chunk.$word[0],$size)<=$width){$chunk.=$word[0];$word=substr($word,1);}if($chunk===''){$chunk=$word[0];$word=substr($word,1);}$out[]=$chunk;}$line.=($line===''?'':' ').$word;}if($line!==''||!$out)$out[]=$line;return $out;}
function rp_color(string $hex):string{return implode(' ',array_map(fn($x)=>sprintf('%.3F',hexdec($x)/255),str_split($hex,2)));}
function rp_rect(float $x,float $y,float $w,float $h,string $fill,string $stroke='D7DDE2'):string{return rp_color($fill).' rg '.rp_color($stroke).' RG '.sprintf('%.2F %.2F %.2F %.2F re B', $x,595-$y-$h,$w,$h)."\n";}
function rp_text(string $bytes,float $x,float $y,float $size=9,bool $bold=false,string $color='25313B'):string{return 'BT /'.($bold?'F2':'F1').' '.$size.' Tf '.rp_color($color).' rg '.sprintf('%.2F %.2F Td',$x,595-$y).' ('.str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$bytes).") Tj ET\n";}
function rp_center(string $bytes,float $x,float $y,float $w,float $size=9,bool $bold=false,string $color='25313B'):string{return rp_text($bytes,$x+max(3,($w-rp_width($bytes,$size))/2),$y,$size,$bold,$color);}
function report_pdf(array $doc):string{
    $pages=[];$page='';$y=0;$W=786;$X=28;
    $newPage=function(array $s,array $widths)use(&$pages,&$page,&$y,$doc,$W,$X){
        if($page!=='')$pages[]=$page;$page=rp_rect($X,24,$W,30,'F5EAD4','D5B779').rp_center('PRIME BAR  /  PRIMEGEST',$X,43,$W,13,true,'865D24');
        $page.=rp_center(rp_bytes($s['title']),$X,79,$W,17,true,'20262D');
        $meta='Emitido em '.$doc['issued'].'  |  Responsável: '.$doc['operator'].'  |  Registros: '.count($s['rows']);$yy=99;foreach(rp_wrap($meta,$W-10,9) as $l){$page.=rp_center($l,$X,$yy,$W,9);$yy+=12;}
        $page.=rp_center(rp_bytes('Período: '.$doc['period'].'  |  Caixa: '.$doc['station']),$X,$yy+1,$W,9);$yy+=18;
        foreach(rp_wrap($s['note'],$W-14,8.5) as $l){$page.=rp_center($l,$X,$yy,$W,8.5,false,'586574');$yy+=11;}
        if($doc['limited']){$page.=rp_center(rp_bytes('ATENÇÃO: até 1.000 registros por seção. Reduza o período.'),$X,$yy+2,$W,9,true,'8A611F');$yy+=15;}
        $y=$yy+8;$h=29;$x=$X;foreach($s['columns'] as $j=>$c){$page.=rp_rect($x,$y,$widths[$j],$h,'343B45','343B45');$lines=rp_wrap($c['label'],$widths[$j]-8,8);foreach($lines as $k=>$l)$page.=rp_center($l,$x,$y+11+$k*9,$widths[$j],8,true,'FFFFFF');$x+=$widths[$j];}$y+=$h;
    };
    foreach(report_sections($doc) as $s){$sum=array_sum(array_column($s['columns'],'width'));$widths=array_map(fn($c)=>$W*$c['width']/$sum,$s['columns']);$newPage($s,$widths);
        if(!$s['rows']){$page.=rp_rect($X,$y,$W,25,'F8FAFB').rp_center('Nenhum registro encontrado.',$X,$y+16,$W,10);continue;}
        foreach($s['rows'] as $i=>$row){$cells=[];$max=1;foreach($row as $j=>$v){$type=report_type($s,$i,$j);$lines=rp_wrap(report_display($v,$type),$widths[$j]-8,8.5);$cells[]=$lines;$max=max($max,count($lines));}$h=max(24,$max*11+10);if($y+$h>552)$newPage($s,$widths);$x=$X;foreach($cells as $j=>$lines){$style=report_type($s,$i,$j)==='status'?report_status_style((string)$row[$j]):0;$fill=match($style){10=>'E7F4EB',11=>'FFF2D9',12=>'FCEBE8',default=>$i%2?'F8FAFB':'FFFFFF'};$color=match($style){10=>'23734B',11=>'8A611F',12=>'A33230',default=>'25313B'};$page.=rp_rect($x,$y,$widths[$j],$h,$fill);foreach($lines as $k=>$l)$page.=rp_center($l,$x,$y+($h-$max*11)/2+9+$k*11,$widths[$j],8.5,$style!==0,$color);$x+=$widths[$j];}$y+=$h;}
    }if($page!=='')$pages[]=$page;
    $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',2=>'',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];$kids=[];$total=count($pages);
    foreach($pages as $i=>$p){$pid=5+2*$i;$sid=$pid+1;$kids[]=$pid.' 0 R';$p.=rp_text('PRIME BAR / PRIMEGEST  |  Fonte: MySQL',$X,575,8,false,'586574').rp_text(rp_bytes('Página '.($i+1).' de '.$total),730,575,8,false,'586574');$objects[$pid]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$sid.' 0 R >>';$objects[$sid]='<< /Length '.strlen($p)." >>\nstream\n".$p.'endstream';}
    $objects[2]='<< /Type /Pages /Count '.$total.' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);$pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$offsets=[0];foreach($objects as $id=>$obj){$offsets[$id]=strlen($pdf);$pdf.=$id." 0 obj\n".$obj."\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 ".count($offsets)."\n0000000000 65535 f \n";for($i=1;$i<count($offsets);$i++)$pdf.=sprintf('%010d 00000 n ', $offsets[$i])."\n";return $pdf.'trailer << /Size '.count($offsets).' /Root 1 0 R >>' ."\nstartxref\n".$xref."\n%%EOF\n";
}
