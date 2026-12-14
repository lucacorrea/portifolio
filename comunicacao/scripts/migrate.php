<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/schema.php';
if ($config['name'] !== 'u784961086_secom') {
    fwrite(STDERR, "Por segurança, este pacote migra somente o banco SECOM configurado.\n"); exit(1);
}
try {
    $db = db();
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'u784961086_secom') throw new RuntimeException('Banco incorreto.');
    $n = renomearTabelasLegadas($db);
    echo "$n tabela(s) legada(s) renomeada(s).\n";
    foreach (['001_base.sql','002_demands.sql','003_workflow.sql'] as $file) {
        $sql = file_get_contents(dirname(__DIR__).'/database/'.$file);
        if ($sql === false) throw new RuntimeException('Arquivo SQL ausente.');
        $sql = preg_replace('/^\s*--[^\r\n]*$/m','',$sql);
        foreach (explode(';',$sql) as $stmt) if (trim($stmt) !== '') $db->exec($stmt);
        echo "$file aplicado.\n";
    }
    $tabelas = tabelasExistentes($db);
    foreach (TABELAS_SECOM as $nome) if (($tabelas[$nome] ?? null) !== 'BASE TABLE') throw new RuntimeException('Tabela esperada ausente.');
    echo "Banco preparado: 12 tabelas em português.\n";
} catch (DomainException $e) {
    fwrite(STDERR, $e->getMessage()."\n"); exit(1);
} catch (Throwable $e) {
    fwrite(STDERR,"Falha na migração: ".get_class($e).' / '.$e->getCode().". Confira versão, permissões e backup do banco SECOM.\n"); exit(1);
}
