<?php
declare(strict_types=1);
function conectar_banco(string $host,int $porta,string $banco,string $usuario,string $senha):PDO {
    if (!class_exists('PDO') || !in_array('mysql',PDO::getAvailableDrivers(),true)) throw new RuntimeException('PDO_MYSQL_MISSING');
    $options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5];
    try { return new PDO("mysql:host={$host};port={$porta};dbname={$banco};charset=utf8mb4",$usuario,$senha,$options); }
    catch(PDOException $e) {
        // Em alguns servidores localhost usa um socket Unix indisponível. Tente TCP apenas nessa situação.
        if($host==='localhost' && (int)($e->errorInfo[1]??0)===2002) return new PDO("mysql:host=127.0.0.1;port={$porta};dbname={$banco};charset=utf8mb4",$usuario,$senha,$options);
        throw $e;
    }
}
function db_diagnostic(Throwable $e,string $stage='',string $ref=''):string {
    if($e->getMessage()==='AUTH_ARGON2_UNAVAILABLE')return 'A hospedagem não oferece Argon2id nem Libsodium para verificar as senhas. Ative sodium ou utilize uma versão PHP com Argon2id. (AUTH-01)';
    if($e->getMessage()==='PDO_MYSQL_MISSING') return 'PHP sem o driver pdo_mysql. Ative a extensão MySQL/PDO no painel da hospedagem. (DB-01)';
    if($e instanceof PDOException){
        $n=(int)($e->errorInfo[1]??0);$state=(string)($e->errorInfo[0]??$e->getCode());
        return match(true){
            in_array($n,[1045,1044,1698],true) => 'Acesso ao MySQL negado. Confira usuário, senha e permissões do usuário sobre o banco. (DB-02)',
            $n===1049 => 'Banco de dados não encontrado. Confira o nome e crie o banco no painel. (DB-03)',
            in_array($n,[2002,2003,2005,2006,2013],true) => 'Não foi possível conectar ao servidor MySQL. Confira host, porta e disponibilidade na hospedagem. (DB-04)',
            $n===1146 || $n===1054 || in_array($state,['42S02','42S22'],true) => 'Estrutura do banco incompleta ou desatualizada. Importe o SQL de instalação ou a atualização correspondente. (DB-05)',
            default => 'Falha em uma operação do banco de dados. Consulte o log PHP da hospedagem. (DB-06)'
        };
    }
    if($e->getMessage()==='DB_SCHEMA_INCOMPLETE')return 'Estrutura do banco incompleta. Importe o SQL de instalação ou a atualização correspondente. (DB-05)';
    return 'Falha interna na etapa '.($stage?:'operação').'. Consulte o log PHP da hospedagem. (PG-01'.($ref?' / '.$ref:'').')';
}
function check_installation(PDO $db):void {
    $required=['pb_guard','pb_stations','pb_users','pb_login_limits','pb_products','pb_shifts','pb_sales','pb_sale_items','pb_stock_moves','pb_deliveries','pb_cash_moves','pb_audit','pb_features','pb_tables','pb_table_orders','pb_table_order_items','pb_user_identity'];
    $tables=$db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if(array_diff($required,$tables)||!$db->query("SELECT id FROM pb_guard WHERE id=1")->fetchColumn()||!$db->query('SELECT id FROM pb_users WHERE active=1 LIMIT 1')->fetchColumn()) throw new RuntimeException('DB_SCHEMA_INCOMPLETE');
}

// Não expõe dados de conexão, consultas SQL, senhas ou caminhos ao navegador.
function log_failure(Throwable $e,string $stage):string {
    $ref=bin2hex(random_bytes(5));
    $kind=get_class($e);
    $detail=$e instanceof PDOException ? 'SQLSTATE='.($e->errorInfo[0]??$e->getCode()).' driver='.($e->errorInfo[1]??'') : 'local='.basename($e->getFile()).':'.$e->getLine();
    if($e instanceof Error && preg_match('/(?:undefined function|undefined constant) [a-zA-Z_0-9\\:()]+/i',$e->getMessage(),$m))$detail.=' '.$m[0];
    if(function_exists('error_log'))error_log('PrimeGest ['.$ref.'] etapa='.$stage.' tipo='.$kind.' '.$detail);
    return $ref;
}
