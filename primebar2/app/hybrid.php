<?php
declare(strict_types=1);
// Local is the sole authority. The cloud replica never accepts operational writes.
function hybrid_mirror():bool {return !local_mode() && is_file(dirname(__DIR__).'/storage/hybrid.php');}
function hybrid_writable():void {if(hybrid_mirror())fail('Réplica da hospedagem: realize operações no PrimeGest da rede local.','PB-SYNC-004');}
function hybrid_local_dir():string {return dirname(db_config_path());}
function hybrid_status():array {
    if(!local_mode())return ['mode'=>hybrid_mirror()?'mirror':'hosted'];
    $dir=hybrid_local_dir();if(!is_file($dir.'/hybrid.json'))return ['mode'=>'unconfigured'];
    $s=json_decode((string)@file_get_contents($dir.'/sync-status.json'),true);
    if(!is_array($s)||!isset($s['checked'])||time()-(int)$s['checked']>120)return ['mode'=>'pending','reference'=>'PB-SYNC-005'];
    return array_intersect_key($s,array_flip(['mode','checked','synced','reference']));
}
