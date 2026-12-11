<?php
require __DIR__.'/../app/core.php';
$dir=sys_get_temp_dir().'/pgkeytest-'.bin2hex(random_bytes(8));mkdir($dir,0700);$path=$dir.'/identity.key.php';
try{$a=identity_master($path);$b=identity_master($path);if(strlen($a)!==32||$a!==$b)throw new RuntimeException('Persistência da chave');$c=identity_master($dir.'/other.php');if($c===$a)throw new RuntimeException('Chaves repetidas');if((fileperms($path)&0777)!==0600)throw new RuntimeException('Permissões da chave');echo "4 verificações de geração, persistência, aleatoriedade e permissões aprovadas.\n";}finally{foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);}
