<?php
require __DIR__.'/../app/core.php';require __DIR__.'/../app/database.php';
$n=0;function verify_test(bool $v,string $label):void{global $n;if(!$v)throw new RuntimeException($label);$n++;}
$p='TesteAutenticacao!123';$native=strong_hash($p);$fallback=strong_hash($p,true);
verify_test(str_starts_with($native,'$argon2id$'),'algoritmo principal');
verify_test(str_starts_with($fallback,'$argon2id$'),'algoritmo alternativo');
verify_test(strong_verify($p,$native,true),'Libsodium verifica hash existente');
verify_test(strong_verify($p,$fallback),'PHP verifica hash alternativo');
verify_test(!strong_verify('errada',$native,true),'senha inválida alternativa');
verify_test(!strong_verify('errada',$fallback),'senha inválida principal');
verify_test(!strong_needs_rehash($native,true),'não rehash desnecessário no alternativo');
verify_test(!strong_needs_rehash($fallback),'não rehash desnecessário no principal');
verify_test(str_contains(db_diagnostic(new RuntimeException('AUTH_ARGON2_UNAVAILABLE')),'AUTH-01'),'diagnóstico de extensão');
verify_test(str_contains(db_diagnostic(new RuntimeException('privado'),'autenticação','abc123'),'PG-01 / abc123'),'referência do erro');
verify_test(!str_contains(db_diagnostic(new RuntimeException('privado'),'autenticação','abc123'),'privado'),'não vaza exceção');
echo "$n testes de compatibilidade e diagnóstico aprovados.\n";
