<?php
// Execute somente em manutenção, com backup completo; a chave antiga é recebida via STDIN.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/core.php';
try{
    require __DIR__.'/../conexao.php';
    fwrite(STDERR,"Informe a chave antiga (64 caracteres hexadecimais) pela entrada padrão e pressione Enter.\n");
    $old=trim((string)fgets(STDIN));if(!preg_match('/^[0-9a-f]{64}$/D',$old))fail('Chave antiga inválida.');
    $old=hex2bin($old);$oldEnc=hash_hkdf('sha256',$old,32,'primegest-cpf-encryption');$oldIdx=hash_hkdf('sha256',$old,32,'primegest-cpf-index');
    $pdo->beginTransaction();one($pdo,'SELECT revision FROM pb_guard WHERE id=1 FOR UPDATE');
    $rows=rows($pdo,'SELECT * FROM pb_user_identity FOR UPDATE');$clear=[];
    if(!$rows){$pdo->commit();echo "Nenhum CPF para migrar.\n";exit;}
    foreach($rows as $r){$raw=base64_decode($r['cpf_encrypted'],true);if($raw===false||strlen($raw)<40)fail('Registro protegido inválido.');$cpf=sodium_crypto_secretbox_open(substr($raw,24),substr($raw,0,24),$oldEnc);if($cpf===false||!cpf_valid($cpf)||!hash_equals($r['cpf_index'],hash_hmac('sha256',$cpf,$oldIdx)))fail('A chave antiga não corresponde a todos os registros. Nenhum CPF foi alterado.');$clear[]=[(int)$r['user_id'],$cpf];}
    identity_master(null,true);
    foreach($clear as [$id,$cpf])run($pdo,'UPDATE pb_user_identity SET cpf_index=?,cpf_encrypted=? WHERE user_id=?',[cpf_index($cpf),cpf_encrypt($cpf),$id]);
    run($pdo,'UPDATE pb_guard SET revision=revision+1 WHERE id=1');$pdo->commit();echo count($clear)." CPF(s) migrado(s). Guarde o arquivo privado storage/identity.key.php em backup seguro.\n";
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,"Migração não concluída. Confira a chave, o backup e o log; repita em manutenção se necessário.\n");exit(1);}
