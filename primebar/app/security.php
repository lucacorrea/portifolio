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
function cpf_valid(string $v):bool{if(!preg_match('/^[0-9]{11}$/D',$v)||preg_match('/^(\d)\1{10}$/D',$v))return false;for($i=9;$i<11;$i++){$s=0;for($j=0;$j<$i;$j++)$s+=(int)$v[$j]*($i+1-$j);if((int)$v[$i]!==((10*$s)%11)%10)return false;}return true;}
// Chave aleatória persistente, fora da raiz pública. Nunca faz parte do ZIP.
function identity_master(?string $path=null,bool $migration=false):string {
    $path??=__DIR__.'/../storage/identity.key.php';
    if(!function_exists('sodium_crypto_secretbox'))fail('Ative a extensão sodium no PHP para utilizar CPF.');
    $oldMask=umask(0077);
    try {
        $lock=@fopen($path.'.lock','c');
        if(!$lock)fail('Permita ao PHP gravar na pasta storage para proteger o CPF.');
        try {
            if(!flock($lock,LOCK_EX))fail('Não foi possível bloquear o arquivo de proteção do CPF.');
            if(!is_file($path)){
                global $pdo;
                if(!$migration && $pdo instanceof PDO && (int)$pdo->query('SELECT COUNT(*) FROM pb_user_identity')->fetchColumn()>0)fail('Há CPFs protegidos com a chave anterior. Entre por e-mail e solicite a migração ao suporte.');
                $secret=bin2hex(random_bytes(32));
                $data="<?php return '".$secret."';\n";
                $tmp=$path.'.'.bin2hex(random_bytes(8)).'.tmp.php';
                if(@file_put_contents($tmp,$data,LOCK_EX)!==strlen($data)||!@rename($tmp,$path)){@unlink($tmp);fail('Não foi possível gravar a proteção do CPF na pasta storage.');}
                @chmod($path,0600);
            }
            $data=@file_get_contents($path);
            if(!is_string($data)||!preg_match("/^<\?php return '([0-9a-f]{64})';\s*$/D",$data,$m))fail('Arquivo de proteção do CPF inválido. Restaure o backup da chave.');
            return hex2bin($m[1]);
        } finally {flock($lock,LOCK_UN);fclose($lock);}
    } finally {umask($oldMask);}
}
function identity_key(string $purpose):string {return hash_hkdf('sha256',identity_master(),32,$purpose);}
function cpf_index(string $cpf):string{return hash_hmac('sha256',$cpf,identity_key('primegest-cpf-index'));}
function cpf_encrypt(string $cpf):string{$nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);return base64_encode($nonce.sodium_crypto_secretbox($cpf,$nonce,identity_key('primegest-cpf-encryption')));}
function cpf_decrypt(string $encoded):string{$raw=base64_decode($encoded,true);if($raw===false||strlen($raw)<40)fail('CPF protegido inválido.');$v=sodium_crypto_secretbox_open(substr($raw,24),substr($raw,0,24),identity_key('primegest-cpf-encryption'));if($v===false)fail('Chave de dados incorreta.');return $v;}
function save_cpf(PDO $db,int $id,mixed $raw):void{if(!is_string($raw))fail('CPF inválido.');if(trim($raw)==='')return;$cpf=cpf_digits($raw);if(!cpf_valid($cpf))fail('CPF inválido.');$idx=cpf_index($cpf);$old=one($db,'SELECT user_id FROM pb_user_identity WHERE cpf_index=?',[$idx]);if($old&&(int)$old['user_id']!==$id)fail('CPF já cadastrado.');run($db,'DELETE FROM pb_user_identity WHERE user_id=?',[$id]);run($db,'INSERT INTO pb_user_identity(user_id,cpf_index,cpf_encrypted) VALUES(?,?,?)',[$id,$idx,cpf_encrypt($cpf)]);}
