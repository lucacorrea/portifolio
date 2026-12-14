<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__).'/app/schema.php';
function verificar(bool $ok, string $nome): void { if (!$ok) throw new RuntimeException($nome); echo "OK: $nome\n"; }
verificar(planoRenomearTabelas([])===[], 'banco novo');
verificar(count(TABELAS_SECOM)===12, '12 tabelas');
verificar(planoRenomearTabelas(array_fill_keys(array_keys(TABELAS_SECOM),'BASE TABLE'))===TABELAS_SECOM,'migração integral');
verificar(planoRenomearTabelas(array_fill_keys(array_values(TABELAS_SECOM),'BASE TABLE'))===[],'reexecução sem renomear');
verificar(planoRenomearTabelas(['roles'=>'BASE TABLE','users'=>'BASE TABLE'])===['roles'=>'perfis','users'=>'usuarios'],'migração parcial');
verificar(planoRenomearTabelas(['outra_tabela'=>'BASE TABLE'])===[],'ignora tabelas alheias');
foreach ([['users'=>'BASE TABLE','usuarios'=>'BASE TABLE'],['users'=>'VIEW'],['usuarios'=>'VIEW']] as $conflito) {
    $bloqueou=false; try { planoRenomearTabelas($conflito); } catch(DomainException) { $bloqueou=true; }
    verificar($bloqueou,'bloqueia conflito ou objeto inválido');
}
