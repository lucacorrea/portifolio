<?php
require __DIR__.'/../app/core.php';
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
$sql=file_get_contents(__DIR__.'/../database/primebar.sql');preg_match('/\$argon2id[^\']+/', $sql, $m); $m[1]=$m[0]??'';
verify_test(isset($m[1]) && strong_verify('PG!ciApPBPUUrUQXCzwMlvFxkNZ#9',$m[1]),'senha inicial do SQL existente');
echo "$n testes de compatibilidade aprovados.\n";
