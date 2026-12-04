<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/security.php';
$checks=[
 'oito perfis'=>count(ROLE_LABELS)===8,
 'somente suporte gerencia contas'=>allows('suporte','accounts')&&!allows('admin','accounts'),
 'suporte separado'=>!allows('suporte','workspace')&&allows('recepcao','workspace'),
 'perfis inválidos negados'=>!allows('fake','workspace')&&!allows('suporte','unknown'),
 'normalização'=>normalizedEmail(' A@EXAMPLE.COM ')==='a@example.com',
 'validação email'=>validEmail('a@example.com')&&!validEmail('a'),
 'senha curta negada'=>!validPassword('12345678901'),
 'senha válida'=>validPassword('UmaSenhaLonga!'),
 'limite bcrypt'=>!validPassword(str_repeat('x',73))&&!validPassword("123456789012\0"),
 'escape html'=>h('<script>')==='&lt;script&gt;',
 'sessão expirada'=>expiredSession(['issued'=>1,'seen'=>1],1802),
 'sessão válida'=>!expiredSession(['issued'=>1,'seen'=>100],101),
 'limite absoluto'=>expiredSession(['issued'=>1,'seen'=>28802],28802),
 'sessão incompleta'=>expiredSession([],100)
];
$_SESSION=[];$token=csrfToken();$checks['csrf']=csrfValid($token)&&!csrfValid('x')&&!csrfValid(null);
foreach($checks as $label=>$ok){if(!$ok){fwrite(STDERR,"FALHA: ".$label."\n");exit(1);}}
echo count($checks)." verificações de segurança básica aprovadas.\n";
