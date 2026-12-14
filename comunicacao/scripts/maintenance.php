<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/accounts.php';require dirname(__DIR__).'/app/demands.php';require dirname(__DIR__).'/app/workflow.php';
$db=db();$db->exec('DELETE FROM limites_login WHERE window_until<=UTC_TIMESTAMP()');$root=wfStorage();$q=$db->query("SELECT id,storage_key FROM midias_demanda WHERE expires_at<=UTC_TIMESTAMP() AND status<>'expired' LIMIT 500");foreach($q->fetchAll() as $m){if(!preg_match('/^[a-f0-9]{64}$/D',$m['storage_key']))continue;$path=$root.'/'.$m['storage_key'];if(!is_file($path)||unlink($path))wfQuery($db,"UPDATE midias_demanda SET status='expired' WHERE id=?",[$m['id']]);}echo "Manutenção concluída.\n";
