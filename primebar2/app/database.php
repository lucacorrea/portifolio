<?php
declare(strict_types=1);
function mysql_driver_number(PDOException $e):int {
    $n=(int)($e->errorInfo[1]??0);
    if($n)return $n;
    // PDO pode não preencher errorInfo quando o construtor falha.
    if(preg_match('/SQLSTATE\[[^\]]+\]\s*\[(\d+)\]/',$e->getMessage(),$m))return (int)$m[1];
    $code=(string)$e->getCode();return ctype_digit($code)&&strlen($code)===4?(int)$code:0;
}
function db_diagnostic(Throwable $e,string $stage='',string $ref=''):string {
    $suffix=$ref?' / '.$ref:'';
    
    if($e->getMessage()==='AUTH_ARGON2_UNAVAILABLE')return 'A hospedagem não oferece Argon2id nem Libsodium. Ative sodium ou PHP com Argon2id. (AUTH-01'.$suffix.')';
    if(str_contains(strtolower($e->getMessage()),'could not find driver') || str_contains($e->getMessage(),'Class "PDO" not found'))return 'Ative a extensão pdo_mysql no PHP da hospedagem. (DB-01'.$suffix.')';
    if($e instanceof Error && str_contains($e->getMessage(),'Failed opening required') && $stage==='conexão')return 'Não foi possível carregar o conexao.php na raiz do projeto. (DB-07'.$suffix.')';
    if($e instanceof PDOException){
        $n=mysql_driver_number($e);$state=(string)($e->errorInfo[0]??$e->getCode());
        $message=match(true){
            in_array($n,[1045,1044,1698],true) || $state==='28000' => 'Acesso ao MySQL negado. Confira usuário, senha e permissões do usuário sobre o banco. (DB-02',
            $n===1049 => 'Banco de dados não encontrado. Confira o nome no painel. (DB-03',
            in_array($n,[2002,2003,2005,2006,2013],true) || str_starts_with($state,'08') => 'Servidor MySQL indisponível. Confira host, porta e disponibilidade na hospedagem. (DB-04',
            $n===1146 || $n===1054 || in_array($state,['42S02','42S22'],true) => 'Estrutura do banco incompleta ou desatualizada. Importe o SQL correspondente. (DB-05',
            default => 'Falha em uma operação do banco de dados. Consulte o log PHP da hospedagem. (DB-06'
        };return $message.$suffix.')';
    }
    if($e->getMessage()==='DB_SCHEMA_INCOMPLETE')return 'Estrutura do banco incompleta. Importe o SQL de instalação ou a atualização correspondente. (DB-05'.$suffix.')';
    if($stage==='conexão')return 'Falha ao iniciar a conexão PHP. Confira o conexao.php e o log com esta referência. (DB-09'.$suffix.')';
    return 'Falha interna na etapa '.($stage?:'operação').'. Consulte o log PHP da hospedagem. (PG-01'.$suffix.')';
}
// A verificação completa do esquema é opcional e exclusiva do diagnóstico CLI.
function check_installation(PDO $db):void {
    $required=['pb_guard','pb_stations','pb_users','pb_login_limits','pb_products','pb_shifts','pb_sales','pb_sale_items','pb_stock_moves','pb_deliveries','pb_cash_moves','pb_audit','pb_features','pb_tables','pb_table_orders','pb_table_order_items','pb_user_identity'];
    $tables=$db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if(array_diff($required,$tables)||!$db->query("SELECT id FROM pb_guard WHERE id=1")->fetchColumn()||!$db->query('SELECT id FROM pb_users WHERE active=1 LIMIT 1')->fetchColumn()) throw new RuntimeException('DB_SCHEMA_INCOMPLETE');
}

// Não expõe dados de conexão, consultas SQL, senhas ou caminhos ao navegador.
function log_failure(Throwable $e,string $stage):string {
    $ref=bin2hex(random_bytes(5));
    $root=$e->getPrevious()??$e;
    $kind=get_class($e).($root!==$e?'/'.get_class($root):'');
    $detail=$root instanceof PDOException ? 'SQLSTATE='.($root->errorInfo[0]??$root->getCode()).' driver='.mysql_driver_number($root) : 'local='.basename($root->getFile()).':'.$root->getLine();
    if($root instanceof Error && preg_match('/(?:undefined function|undefined constant) [a-zA-Z_0-9\\:()]+/i',$root->getMessage(),$m))$detail.=' '.$m[0];
    if(function_exists('error_log'))error_log('PrimeGest ['.$ref.'] etapa='.$stage.' tipo='.$kind.' '.$detail);
    return $ref;
}
