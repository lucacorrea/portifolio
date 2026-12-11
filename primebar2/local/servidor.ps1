# Windows 10/11 x64; PowerShell 5.1. No XAMPP, Docker or cloud service.
param([switch]$Backup,[switch]$ConfigurarRede,[switch]$Automatico)
$ErrorActionPreference='Stop'
$root=(Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$homeDir=Join-Path $env:LOCALAPPDATA 'PrimeGestLocal'
$runtime=Join-Path $homeDir 'runtime'
$private=Join-Path $homeDir 'private'
$logs=Join-Path $homeDir 'logs'
$database=Join-Path $homeDir 'data'
$backupDir=Join-Path $homeDir 'backups'
$ready=Join-Path $private 'ready.flag'
$port=33317; $phpPort=39071; $webPort=8443
$utf8=New-Object System.Text.UTF8Encoding($false)
function Write-Utf8([string]$path,[string]$text){[IO.File]::WriteAllText($path,$text,$utf8)}
function Fail([string]$message){throw "$message (Ref. PB-LOCAL-001)"}
function New-Secret { $bytes=New-Object byte[] 24; $rng=[Security.Cryptography.RandomNumberGenerator]::Create();try{$rng.GetBytes($bytes)}finally{$rng.Dispose()};return ([BitConverter]::ToString($bytes)).Replace('-','').ToLowerInvariant() }
function Find-Bin([string]$dir,[string[]]$names){foreach($name in $names){$item=Get-ChildItem -LiteralPath $dir -Recurse -File -Filter $name -ErrorAction SilentlyContinue | Select-Object -First 1;if($item){return $item.FullName}};return $null}
function Ensure-Package([string]$name,[string[]]$bins){
 $dest=Join-Path $runtime $name
 $bin=Find-Bin $dest $bins
 if($bin){return $bin}
 $zip=Join-Path $PSScriptRoot "pacotes\$name.zip"
 if(!(Test-Path -LiteralPath $zip)){Fail "Pacote $name.zip ausente. Siga local\LEIA-ME.md para baixar os ZIPs oficiais."}
 New-Item -ItemType Directory -Path $dest -Force | Out-Null
 Expand-Archive -LiteralPath $zip -DestinationPath $dest -Force
 $bin=Find-Bin $dest $bins;if(!$bin){Fail "Executavel de $name nao encontrado no ZIP."};return $bin
}
function Quote-Args([string[]]$items){return (($items|ForEach-Object {'"'+$_+'"'}) -join ' ')}
function Start-Logged([string]$exe,[string[]]$arguments,[string]$name){
 return Start-Process -FilePath $exe -ArgumentList (Quote-Args $arguments) -WorkingDirectory (Split-Path $exe) -RedirectStandardOutput (Join-Path $logs "$name.out.log") -RedirectStandardError (Join-Path $logs "$name.err.log") -WindowStyle Hidden -PassThru
}
function Check-Exit([string]$label){if($LASTEXITCODE -ne 0){Fail "$label falhou. Confira os logs."}}
function Import-Sql([string]$file,[string]$options){
 $p=Start-Process -FilePath $mysql -ArgumentList (Quote-Args @("--defaults-file=$options",'--database=primebar','--default-character-set=utf8mb4','--binary-mode')) -RedirectStandardInput $file -RedirectStandardOutput (Join-Path $logs 'import.out.log') -RedirectStandardError (Join-Path $logs 'import.err.log') -WindowStyle Hidden -Wait -PassThru
 if($p.ExitCode -ne 0){Fail 'Importacao SQL falhou. Nao repita sobre um banco parcial; consulte import.err.log.'}
}
function Db-Exec([string]$options,[string]$sql){& $mysql "--defaults-file=$options" --batch --skip-column-names --execute=$sql;Check-Exit 'Comando SQL'}
function Wait-Port([int]$p,$process){for($i=0;$i -lt 60;$i++){if($process.HasExited){Fail "Processo encerrou antes de iniciar (porta $p)."};$c=New-Object Net.Sockets.TcpClient;try{$c.Connect('127.0.0.1',$p);return}catch{Start-Sleep -Milliseconds 500}finally{$c.Dispose()}};Fail "Porta $p nao respondeu."}
function Assert-Free([int]$p){$c=New-Object Net.Sockets.TcpClient;try{$c.Connect('127.0.0.1',$p);Fail "Porta $p ja esta em uso. Feche a outra instancia."}catch [Net.Sockets.SocketException]{}finally{$c.Dispose()}}
function Client-Config([string]$path,[string]$user,[string]$password){Write-Utf8 $path "[client]`nhost=127.0.0.1`nport=$port`nprotocol=tcp`nuser=$user`npassword=$password`n"}
function Assert-Schema([string]$options){
 $count=Db-Exec $options "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='primebar' AND table_name IN ('pb_guard','pb_stations','pb_users','pb_login_limits','pb_products','pb_shifts','pb_sales','pb_sale_items','pb_stock_moves','pb_deliveries','pb_cash_moves','pb_audit','pb_features','pb_tables','pb_table_orders','pb_table_order_items','pb_user_identity');"
 if([int]$count -ne 17){Fail 'Banco local incompleto: esperadas 17 tabelas.'}
 $check=Db-Exec $options "SELECT (SELECT COUNT(*) FROM primebar.pb_guard WHERE id=1)+(SELECT COUNT(*) FROM primebar.pb_features WHERE id=1)+(SELECT COUNT(*) FROM primebar.pb_stations WHERE id IN (1,2));"
 if([int]$check -ne 4){Fail 'Banco sem registros de controle. Ref. PB-BD-001.'}
 $admin=Db-Exec $options "SELECT COUNT(*) FROM primebar.pb_users WHERE role='SUPORTE' AND active=1;"
 if([int]$admin -lt 1){Fail 'Nao existe usuario de suporte ativo no banco.'}
}
$server=$fcgi=$web=$sync=$null;$mutex=$null;$locked=$false;$exitCode=0
try{
 foreach($d in @($homeDir,$runtime,$private,$logs,$backupDir)){New-Item -ItemType Directory -Path $d -Force|Out-Null}
 $rootOpts=Join-Path $private 'root.cnf';$appOpts=Join-Path $private 'app.cnf';$dbPhp=Join-Path $private 'conexao.php'
 if($Backup){
  if(!(Test-Path $ready)){Fail 'Banco local ainda nao inicializado.'}
  $dump=Find-Bin (Join-Path $runtime 'mariadb') @('mariadb-dump.exe','mysqldump.exe');if(!$dump){Fail 'Programa de backup ausente.'}
  $file=Join-Path $backupDir ('primebar_'+(Get-Date -Format 'yyyyMMdd_HHmmss_fff')+'.sql');$temp="$file.part"
  & $dump "--defaults-file=$rootOpts" --single-transaction --quick --hex-blob --default-character-set=utf8mb4 "--result-file=$temp" primebar
  if($LASTEXITCODE -ne 0){Remove-Item $temp -ErrorAction SilentlyContinue;Fail 'Backup falhou; confirme se o servidor esta ligado.'};Move-Item $temp $file;Write-Host "Backup criado: $file";return
 }
 $mutex=New-Object Threading.Mutex($false,'Local\PrimeGestLocalV131');$locked=$mutex.WaitOne(0);if(!$locked){Fail 'O servidor PrimeGest ja esta aberto.'}
 $php=Ensure-Package 'php' @('php.exe');$phpDir=Split-Path $php;$phpCgi=Join-Path $phpDir 'php-cgi.exe';if(!(Test-Path $phpCgi)){Fail 'php-cgi.exe ausente.'}
 $maria=Ensure-Package 'mariadb' @('mariadbd.exe','mysqld.exe');$mariaBin=Split-Path $maria;$mariaDir=Split-Path $mariaBin
 $mysql=Find-Bin $mariaBin @('mariadb.exe','mysql.exe');$adminExe=Find-Bin $mariaBin @('mariadb-admin.exe','mysqladmin.exe');$init=Find-Bin $mariaBin @('mariadb-install-db.exe','mysql_install_db.exe');if(!$mysql -or !$adminExe -or !$init){Fail 'ZIP MariaDB incompleto.'}
 $caddy=Ensure-Package 'caddy' @('caddy.exe')
 foreach($p in @($port,$phpPort,$webPort)){Assert-Free $p}
 $phpIni=Join-Path $private 'php.ini';$sessions=Join-Path $private 'sessions';New-Item -ItemType Directory -Path $sessions -Force|Out-Null
 Write-Utf8 $phpIni @"
[PHP]
extension_dir="$phpDir\ext"
extension=pdo_mysql
extension=sodium
extension=openssl
extension=zip
extension=mbstring
cgi.fix_pathinfo=0
cgi.force_redirect=0
expose_php=Off
display_errors=Off
log_errors=On
error_log="$logs\php.log"
session.save_path="$sessions"
session.use_strict_mode=1
session.use_only_cookies=1
date.timezone=America/Manaus
memory_limit=256M
"@
 $env:PHPRC=$phpIni;$env:PRIMEGEST_LOCAL_CONFIG=$dbPhp;$env:PHP_FCGI_MAX_REQUESTS='0'
 & $php -c $phpIni (Join-Path $PSScriptRoot 'check.php');if($LASTEXITCODE -ne 0){Fail 'PHP nao inicializou. Verifique o Visual C++ Redistributable x64 e as extensoes.'}
 $fresh=!(Test-Path $ready)
 if($fresh){
  if($Automatico){Fail "Preparacao inicial necessaria; execute INICIAR-PRIMEGEST.cmd uma vez."}
  if(Test-Path $database){Fail "Existe banco sem marcador de instalacao. Preserve $database e consulte o suporte; nao sera apagado."}
  $import=Read-Host 'Caminho do backup SQL completo (Enter para criar banco novo)';$import=$import.Trim('"')
  if($import -and !(Test-Path -LiteralPath $import -PathType Leaf)){Fail 'Backup informado nao encontrado.'}
  if($import){$import=(Resolve-Path -LiteralPath $import).Path;if(Select-String -LiteralPath $import -Pattern '^\s*(USE\s|CREATE\s+(DATABASE|SCHEMA)|DROP\s+(DATABASE|SCHEMA))' -Quiet){Fail 'Exporte sem CREATE DATABASE, DROP DATABASE ou USE. Selecione somente as tabelas PrimeBar.'}}
  $rootPass=New-Secret;$appPass=New-Secret
  Client-Config $rootOpts 'root' $rootPass;Client-Config $appOpts 'primegest_app' $appPass
  & $init "--datadir=$database" "--password=$rootPass";Check-Exit 'Inicializacao MariaDB'
  Write-Utf8 $dbPhp @"
<?php
`$pdo=new PDO('mysql:host=127.0.0.1;port=$port;dbname=primebar;charset=utf8mb4','primegest_app','$appPass',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
`$pdo->exec("SET time_zone = '-04:00'");
"@
 }else{foreach($f in @($rootOpts,$appOpts,$dbPhp,$database)){if(!(Test-Path $f)){Fail 'Arquivos privados do banco ausentes. Nao sera recriado.'}}}
 $dbIni=Join-Path $private 'server.cnf'
 Write-Utf8 $dbIni "[mysqld]`nbasedir=`"$($mariaDir.Replace('\','/'))`"`ndatadir=`"$($database.Replace('\','/'))`"`nport=$port`nbind-address=127.0.0.1`ncharacter-set-server=utf8mb4`ncollation-server=utf8mb4_unicode_ci`ndefault-time-zone=-04:00`n"
 $server=Start-Logged $maria @("--defaults-file=$dbIni",'--console') 'mariadb'
 Wait-Port $port $server
 $ok=$false;for($i=0;$i -lt 30;$i++){& $adminExe "--defaults-file=$rootOpts" ping --silent 2>$null;if($LASTEXITCODE -eq 0){$ok=$true;break};Start-Sleep -Seconds 1};if(!$ok){Fail 'MariaDB nao autenticou.'}
 if($fresh){
  Db-Exec $rootOpts "CREATE DATABASE primebar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER 'primegest_app'@'127.0.0.1' IDENTIFIED BY '$appPass'; GRANT ALL PRIVILEGES ON primebar.* TO 'primegest_app'@'127.0.0.1';"
  if($import){Import-Sql $import $appOpts}else{
   $initial='PG-'+(New-Secret).Substring(0,24)+'!';$env:PG_SETUP_PASSWORD=$initial
   try{$hash=(& $php -c $phpIni (Join-Path $PSScriptRoot 'hash.php'));Check-Exit 'Geracao da senha inicial'}finally{Remove-Item Env:PG_SETUP_PASSWORD -ErrorAction SilentlyContinue}
   if($hash -notmatch '^\$argon2id\$'){Fail 'Hash inicial invalido.'}
   $schema=[IO.File]::ReadAllText((Join-Path $root 'database\primebar.sql'))
   $schema=[regex]::Replace($schema,'(?m)^INSERT IGNORE INTO pb_users\(name,email,password_hash,role\).*?;\r?$','')
   $schema+="`nINSERT INTO pb_users(name,email,password_hash,role) VALUES('Suporte local','suporte@primegest.local','$hash','SUPORTE');`n"
   $seed=Join-Path $private 'bootstrap.sql';Write-Utf8 $seed $schema;try{Import-Sql $seed $appOpts}finally{Remove-Item $seed -ErrorAction SilentlyContinue}
  }
  # Repair only missing seed rows, never overwrite imported settings or revisions.
  Db-Exec $rootOpts "INSERT IGNORE INTO primebar.pb_guard(id,revision) VALUES(1,0); INSERT IGNORE INTO primebar.pb_features(id,tables_enabled,menu_enabled) VALUES(1,0,0); INSERT IGNORE INTO primebar.pb_stations(id,name) VALUES(1,'Bar'),(2,'Boate');"
  Assert-Schema $rootOpts
  Db-Exec $rootOpts "REVOKE ALL PRIVILEGES ON primebar.* FROM 'primegest_app'@'127.0.0.1'; GRANT SELECT,INSERT,UPDATE,DELETE ON primebar.* TO 'primegest_app'@'127.0.0.1';"
  Write-Utf8 $ready 'PrimeGest local v1.32'
  if(!$import){Write-Host "Usuario inicial: suporte@primegest.local" -ForegroundColor Yellow;Write-Host "Senha inicial (anote agora): $initial" -ForegroundColor Yellow}
 }else{Assert-Schema $rootOpts}
 $networkFile=Join-Path $private 'rede.txt'
 if($ConfigurarRede -or !(Test-Path $networkFile)){if($Automatico){Fail "Configure a rede uma vez antes do inicio automatico."};$addr=Read-Host 'IP privado deste computador para outros caixas (Enter: somente este PC)'}else{$addr=[IO.File]::ReadAllText($networkFile)}
 $addr=$addr.Trim();$lan=$false
 if($addr){$parsed=$null;if(![Net.IPAddress]::TryParse($addr,[ref]$parsed) -or $parsed.AddressFamily -ne [Net.Sockets.AddressFamily]::InterNetwork -or $addr -notmatch '^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.)'){Fail 'Informe IPv4 privado valido.'};if(!(Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue|Where-Object IPAddress -eq $addr)){Fail 'Este IP nao pertence a este computador.'};$lan=$true}
 Write-Utf8 $networkFile $addr
 $sites="https://localhost:$webPort, https://127.0.0.1:$webPort";$bind='127.0.0.1';if($lan){$sites+=", https://${addr}:$webPort";$bind+=" $addr"}
 $certs=(Join-Path $private 'caddy').Replace('\','/');$siteRoot=$root.Replace('\','/');$config=Join-Path $private 'Caddyfile'
 $static='/assets/cpf.js /assets/login.js /assets/menu.js /assets/offline-page.js /assets/offline-store.js /assets/offline.css /assets/pwa.js /assets/qr.js /assets/system.js /assets/style.css /assets/pwa/apple-touch-icon.png /assets/pwa/icon-192.png /assets/pwa/icon-512.png /assets/pwa/icon-maskable-512.png'
 Write-Utf8 $config @"
{
 admin off
 auto_https disable_redirects
 skip_install_trust
 storage file_system {
  root "$certs"
 }
}
$sites {
 bind $bind
 tls internal
 root * "$siteRoot"
 route {
  @private not path / /index.php /menu.php /manifest.webmanifest /sw.js /offline.html $static
  respond @private 404
  rewrite / /index.php
  @php path /index.php /menu.php
  php_fastcgi @php 127.0.0.1:$phpPort
  file_server
 }
}
"@
 & $caddy validate --config $config --adapter caddyfile;Check-Exit 'Validacao Caddy'
 # Primeiro pareamento exige bases idênticas e Internet. Depois, nunca bloqueia por falta de Internet.
 $hybridConfig=Join-Path $private 'hybrid.json';$hybridBase=Join-Path $private 'sync-base.json';$worker=Join-Path $PSScriptRoot 'sync-worker.php'
 if((Test-Path $hybridConfig) -and !(Test-Path $hybridBase)){
  & $php -c $phpIni $worker --once
  if($LASTEXITCODE -ne 0){Fail 'Pareamento inicial nao confirmado. Confira a replica, a Internet e o log PHP (PB-SYNC). Nao opere em duas bases.'}
 }
 $fcgi=Start-Logged $phpCgi @('-c',$phpIni,'-b',"127.0.0.1:$phpPort") 'php-cgi';Wait-Port $phpPort $fcgi
 $web=Start-Logged $caddy @('run','--config',$config,'--adapter','caddyfile') 'caddy';Wait-Port $webPort $web
 $crt=Join-Path $private 'caddy\pki\authorities\local\root.crt';for($i=0;$i -lt 30 -and !(Test-Path $crt);$i++){Start-Sleep -Milliseconds 500};if(!(Test-Path $crt)){Fail 'Certificado local nao gerado.'}
 Write-Host "Certificado publico: $crt";$ca=New-Object Security.Cryptography.X509Certificates.X509Certificate2($crt)
 if(!(Test-Path ('Cert:\CurrentUser\Root\'+$ca.Thumbprint))){if($Automatico){Fail 'Certificado local ainda nao confiavel; execute a preparacao inicial.'};if((Read-Host 'Confiar no certificado local neste usuario Windows? (S/N)') -match '^[Ss]$'){& certutil.exe -user -addstore Root $crt;Check-Exit 'Instalacao certificado'}else{Fail 'Confie no certificado local antes de acessar o sistema.'}}
 $url="https://localhost:$webPort/index.php"
 $response=Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 20
 if($response.StatusCode -ne 200 -or $response.Content -notmatch 'PrimeGest'){Fail 'Teste HTTP local falhou.'}
 foreach($hidden in @('/conexao.php','/app/core.php','/local/servidor.ps1','/database/primebar.sql')){
  try{$r=Invoke-WebRequest -Uri ("https://localhost:$webPort"+$hidden) -UseBasicParsing -TimeoutSec 10;Fail "Arquivo privado acessivel: $hidden"}catch{if(!$_.Exception.Response -or [int]$_.Exception.Response.StatusCode -ne 404){throw}}
 }
 Write-Host "PrimeGest: https://localhost:$webPort/index.php" -ForegroundColor Green
 if($lan){Write-Host "Outros dispositivos: https://${addr}:$webPort/index.php" -ForegroundColor Green;Write-Host 'Instale somente root.crt nos dispositivos autorizados. Libere TCP 8443 na rede privada, se necessario.'}
 if(Test-Path $hybridConfig){$sync=Start-Logged $php @('-c',$phpIni,$worker) 'sync'}
 if(!$Automatico){
  try{
   $taskArgs='-NoProfile -NonInteractive -WindowStyle Hidden -ExecutionPolicy Bypass -File "'+(Join-Path $PSScriptRoot 'servidor.ps1')+'" -Automatico'
   $account=[Security.Principal.WindowsIdentity]::GetCurrent().Name
   $taskAction=New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $taskArgs
   $taskTrigger=New-ScheduledTaskTrigger -AtLogOn -User $account
   $taskPrincipal=New-ScheduledTaskPrincipal -UserId $account -LogonType Interactive -RunLevel Limited
   $taskSettings=New-ScheduledTaskSettingsSet -ExecutionTimeLimit ([TimeSpan]::Zero) -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 1) -MultipleInstances IgnoreNew -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
   Register-ScheduledTask -TaskName 'PrimeGestLocal' -Action $taskAction -Trigger $taskTrigger -Principal $taskPrincipal -Settings $taskSettings -Force | Out-Null
   Write-Host 'Inicio automatico registrado para este usuario Windows.' -ForegroundColor Green
  }catch{Write-Warning 'Nao foi possivel registrar inicio automatico (Ref. PB-LOCAL-002). Solicite permissao ao administrador e repita a preparacao.'}
  Start-Process $url
 }
 Write-Host 'Servidor em execucao. Nao precisa agir quando a internet cair ou voltar. Mantenha o computador ligado.'
 while(!$server.HasExited -and !$fcgi.HasExited -and !$web.HasExited){
  if((Test-Path $hybridConfig) -and (!$sync -or $sync.HasExited)){$sync=Start-Logged $php @('-c',$phpIni,$worker) 'sync'}
  Start-Sleep -Seconds 5
 }
 Fail 'Um componente local parou. Confira os logs.'
}catch{Write-Host ($_.Exception.Message+' [Ref. PB-LOCAL-001]') -ForegroundColor Red;Write-Host "Logs: $logs";$exitCode=1}
finally{
 foreach($p in @($sync,$web,$fcgi)){if($p -and !$p.HasExited){Stop-Process -Id $p.Id -ErrorAction SilentlyContinue}}
 if($server -and !$server.HasExited){try{& $adminExe "--defaults-file=$rootOpts" shutdown; if(!$server.WaitForExit(30000)){Write-Warning 'MariaDB ainda executando; finalize de forma segura antes de reiniciar.'}}catch{Write-Warning 'Nao foi possivel encerrar MariaDB automaticamente.'}}
 if($mutex){if($locked){$mutex.ReleaseMutex()};$mutex.Dispose()}
}
exit $exitCode
