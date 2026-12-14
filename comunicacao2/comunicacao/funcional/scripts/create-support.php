<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/accounts.php';
if($argc!==3){fwrite(STDERR,"Uso: php scripts/create-support.php 'Nome' 'email' < senha via entrada padrão\n");exit(1);}
try{
 $password=rtrim((string)fgets(STDIN),"\r\n");
 $id=createAccount(db(),$argv[1],$argv[2],'suporte',$password,null);
 fwrite(STDOUT,"Conta de suporte criada: ID ".$id.". Troca obrigatória no primeiro acesso.\n");
}catch(DomainException $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
catch(Throwable $e){fwrite(STDERR,"Falha na criação. Confira configuração, banco e migração.\n");exit(1);}
