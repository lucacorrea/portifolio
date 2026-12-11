<?php
declare(strict_types=1);
// Erros de inicialização tipados: nunca inclua credenciais nas mensagens públicas.
final class PrimeDbError extends RuntimeException {
    public function __construct(public readonly string $diagnostic, ?Throwable $previous=null) {
        parent::__construct($diagnostic,0,$previous);
    }
}
function mysql_driver_number(PDOException $e):int {
    $n=(int)($e->errorInfo[1]??0);
    if($n)return $n;
    // PDO pode não preencher errorInfo quando o construtor falha.
    if(preg_match('/SQLSTATE\[[^\]]+\]\s*\[(\d+)\]/',$e->getMessage(),$m))return (int)$m[1];
    $code=(string)$e->getCode();return ctype_digit($code)&&strlen($code)===4?(int)$code:0;
}
function conectar_banco(string $host,int $porta,string $banco,string $usuario,string $senha):PDO {
    if (!class_exists('PDO') || !in_array('mysql',PDO::getAvailableDrivers(),true)) throw new PrimeDbError('DB-01');
    if($host===''||$banco===''||$usuario===''||$porta<1||$porta>65535||strpbrk($host.$banco,";\r\n")!==false)throw new PrimeDbError('DB-08');
    // Opções essenciais e suportadas pelo PDO MySQL; sem atributos opcionais no construtor.
    $options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
    try { return new PDO("mysql:host={$host};port={$porta};dbname={$banco};charset=utf8mb4",$usuario,$senha,$options); }
    catch(PDOException $e) {
        if($host==='localhost' && mysql_driver_number($e)===2002) return new PDO("mysql:host=127.0.0.1;port={$porta};dbname={$banco};charset=utf8mb4",$usuario,$senha,$options);
        throw $e;
    }
}
function db_diagnostic(Throwable $e,string $stage='',string $ref=''):string {
    $suffix=$ref?' / '.$ref:'';
    $code=$e instanceof PrimeDbError?$e->diagnostic:'';
    if($e->getMessage()==='AUTH_ARGON2_UNAVAILABLE')return 'A hospedagem não oferece Argon2id nem Libsodium. Ative sodium ou PHP com Argon2id. (AUTH-01'.$suffix.')';
    if($code==='DB-01'||$e->getMessage()==='PDO_MYSQL_MISSING') return 'PHP sem o driver pdo_mysql. Ative a extensão MySQL/PDO no painel da hospedagem. (DB-01'.$suffix.')';
    if($code==='DB-07')return 'O PHP não conseguiu abrir primebar/conexao.php. Confira se o arquivo está na hospedagem (ao lado das pastas app e public), com nome exato e permissão 644. (DB-07'.$suffix.')';
    if($code==='DB-10')return 'A configuração open_basedir do PHP impede o acesso ao conexao.php. Solicite à hospedagem a liberação da pasta primebar inteira. (DB-10'.$suffix.')';
    if($code==='DB-11')return 'O PHP recebeu acesso negado ao conexao.php. Confira proprietário e permissões do arquivo (644) e da pasta primebar (755). (DB-11'.$suffix.')';
    if($code==='DB-08')return 'Configuração do conexao.php inválida ou o arquivo não criou a conexão PDO. Reenvie o conexao.php desta versão e confira os dados. (DB-08'.$suffix.')';
    if($code==='DB-09')return 'Falha ao executar conexao.php. Confira a versão PHP (8.2+) e o log com esta referência. (DB-09'.$suffix.')';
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
// Caminho absoluto do projeto, independente do diretório de execução, URL e DOCUMENT_ROOT.
function prime_root():string { return dirname(__DIR__); }
function prime_config_path():string { return prime_root().DIRECTORY_SEPARATOR.'conexao.php'; }
// A tentativa real de inclusão é a autoridade: não rejeitar uma configuração
// válida por causa de is_file/is_readable, cache de stat ou caminhos com /../.
function prime_database(?string $file=null):PDO {
    $file??=prime_config_path();
    $loadWarning=null;
    set_error_handler(static function(int $severity,string $message,string $source,int $line)use(&$loadWarning):bool {
        if($severity===E_WARNING && $source===__FILE__ && str_contains($message,'require(')) {
            if(stripos($message,'open_basedir')!==false)$loadWarning='DB-10';
            elseif($loadWarning!=='DB-10' && stripos($message,'permission denied')!==false)$loadWarning='DB-11';
            elseif($loadWarning===null)$loadWarning='DB-07';
            return true;
        }
        return false;
    });
    try {
        $pdo=null;
        $result=require $file;
        if($result instanceof PDO)$pdo=$result;
        if(!$pdo instanceof PDO)throw new PrimeDbError('DB-08');
        return $pdo;
    } catch(PrimeDbError|PDOException $e){throw $e;}
    catch(Throwable $e){throw new PrimeDbError($loadWarning??'DB-09',$e);}
    finally { restore_error_handler(); }
}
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
