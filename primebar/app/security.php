<?php
declare(strict_types=1);
// Argon2id nativo ou Libsodium, sem baixar a proteção das senhas.
function native_argon2id():bool{return defined('PASSWORD_ARGON2ID') && in_array('argon2id',password_algos(),true);}
function sodium_argon2id():bool{return function_exists('sodium_crypto_pwhash_str') && function_exists('sodium_crypto_pwhash_str_verify') && function_exists('sodium_crypto_pwhash_str_needs_rehash');}
function strong_hash(string $password,bool $forceSodium=false):string{
    if(!$forceSodium && native_argon2id())return password_hash($password,constant('PASSWORD_ARGON2ID'),['memory_cost'=>65536,'time_cost'=>3,'threads'=>1]);
    if(sodium_argon2id())return sodium_crypto_pwhash_str($password,3,64*1024*1024);
    throw new RuntimeException('AUTH_ARGON2_UNAVAILABLE');
}
function strong_verify(string $password,string $hash,bool $forceSodium=false):bool{
    if(str_starts_with($hash,'$argon2id$')||str_starts_with($hash,'$argon2i$')){
        if(!$forceSodium && in_array(str_starts_with($hash,'$argon2id$')?'argon2id':'argon2i',password_algos(),true))return password_verify($password,$hash);
        if(sodium_argon2id())return sodium_crypto_pwhash_str_verify($hash,$password);
        throw new RuntimeException('AUTH_ARGON2_UNAVAILABLE');
    }
    return password_verify($password,$hash);
}
function strong_needs_rehash(string $hash,bool $forceSodium=false):bool{
    if(!$forceSodium && native_argon2id())return password_needs_rehash($hash,constant('PASSWORD_ARGON2ID'),['memory_cost'=>65536,'time_cost'=>3,'threads'=>1]);
    if(sodium_argon2id())return !str_starts_with($hash,'$argon2id$')||sodium_crypto_pwhash_str_needs_rehash($hash,3,64*1024*1024);
    throw new RuntimeException('AUTH_ARGON2_UNAVAILABLE');
}
function cpf_digits(string $v):string{return preg_replace('/[^0-9]/','',$v);}
// CPF é um identificador de acesso: qualquer sequência de onze dígitos.
function cpf_valid(string $v):bool{return preg_match('/^[0-9]{11}$/D',$v)===1;}
// O índice mantém a coluna UNIQUE existente, sem exigir extensão ou chave externa.
function cpf_index(string $cpf):string{return hash('sha256','primegest-cpf-v112:'.$cpf);}
// Compatibilidade somente de leitura com índices anteriores: HMAC não depende de Sodium.
function cpf_legacy_index(string $cpf):?string{
    $path=__DIR__.'/../storage/identity.key.php';
    $data=@file_get_contents($path);
    if(!is_string($data)||!preg_match("/^<\\?php return '([0-9a-f]{64})';\\s*$/D",$data,$m))return null;
    return hash_hmac('sha256',$cpf,hash_hkdf('sha256',hex2bin($m[1]),32,'primegest-cpf-index'));
}
function cpf_indices(string $cpf):array{$current=cpf_index($cpf);return [$current,cpf_legacy_index($cpf)??$current];}
function save_cpf(PDO $db,int $id,mixed $raw):void{
    if(!is_string($raw))fail('CPF inválido.');
    if(trim($raw)==='')return;
    $cpf=cpf_digits($raw);
    if(!cpf_valid($cpf))fail('Informe os 11 números do CPF.');
    $indices=cpf_indices($cpf);
    foreach(rows($db,'SELECT user_id FROM pb_user_identity WHERE cpf_index IN (?,?)',$indices) as $old){
        if((int)$old['user_id']!==$id)fail('CPF já cadastrado.');
    }
    // Reutiliza a coluna histórica cpf_encrypted, agora com os 11 dígitos em texto puro.
    run($db,'DELETE FROM pb_user_identity WHERE user_id=?',[$id]);
    run($db,'INSERT INTO pb_user_identity(user_id,cpf_index,cpf_encrypted) VALUES(?,?,?)',[$id,$indices[0],$cpf]);
}
