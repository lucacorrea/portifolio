<?php
declare(strict_types=1);
require_once __DIR__.'/../app/relatorios.php';
try {
    $u=require_login(true);
    if($_SERVER['REQUEST_METHOD']!=='POST')throw new HttpError('Utilize os botões do painel para emitir o relatório.',405);
    verify_csrf();$c=context($u);
    $m=post_string('module',80);$mode=post_string('mode',20);
    if(!in_array($mode,['xlsx','print','minuta'],true))throw new HttpError('Formato inválido.',400);
    $filters=rpt_request_filters($_POST);
    if($mode==='minuta'&&(empty(schema()['PAGES'][$m]['document'])||$filters['record']===''))throw new HttpError('Minuta inválida.',400);
    $rows=rpt_load_rows($c,$m);
    $d=rpt_dataset($m,$rows,$filters,$u,env_value('APP_ENV','teste'),!empty(schema()['PAGES'][$m]['check'])?checklist_items():[]);
    if($filters['record']!==''&&!$d['total'])throw new HttpError('Registro não encontrado ou indisponível.',404);
    // Geração anterior ao envio de cabeçalhos, para evitar downloads inválidos em caso de falha.
    $content=$mode==='xlsx'?rpt_xlsx_bytes($d):rpt_print_document($d,$mode);
    audit_log('relatorio.'.$mode,$m,$filters['record']?:null,['total'=>$d['total'],'effective_role'=>$c['role'],'effective_org'=>$c['org']]);
    session_write_close();
    if($mode==='xlsx'){
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="'.rpt_filename($m,'xlsx').'"');
        header('Content-Length: '.strlen($content));
    }else header('Content-Type: text/html; charset=utf-8');
    echo $content;
}catch(Throwable $e){
    if(!$e instanceof HttpError)error_log('[CGM360 relatórios] '.$e);
    $code=$e instanceof HttpError?$e->httpCode:500;
    $message=$e instanceof HttpError?$e->getMessage():'Não foi possível emitir o relatório. Confira a conexão com o banco e tente novamente.';
    if(($_POST['mode']??'')==='xlsx')json_reply(['error'=>$message],$code);
    http_response_code($code);header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Relatório indisponível | CGM360</title><body><h1>Relatório indisponível</h1><p>'.htmlspecialchars($message,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</p><p>Volte ao painel e tente novamente.</p></body></html>';
}
