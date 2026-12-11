# Preparacao unica, antes do primeiro uso hibrido. Nao e necessaria durante vendas.
$ErrorActionPreference='Stop'
try{
 $private=Join-Path $env:LOCALAPPDATA 'PrimeGestLocal\private'
 New-Item -ItemType Directory -Force -Path $private | Out-Null
 $file=Join-Path $private 'hybrid.json'
 foreach($f in @($file,(Join-Path $private 'sync-base.json'),(Join-Path $private 'sync-pending.json'))){if(Test-Path $f){throw 'Ja existe configuracao ou pareamento. Nao redefina sem backup e reconciliacao. (Ref. PB-SYNC-002)'}}
 $url=(Read-Host 'URL HTTPS da hospedagem terminada em /sync.php').Trim();$uri=$null
 if(![Uri]::TryCreate($url,[UriKind]::Absolute,[ref]$uri) -or $uri.Scheme -ne 'https' -or !$uri.AbsolutePath.EndsWith('/sync.php') -or $uri.UserInfo -or $uri.Query -or $uri.Fragment){throw 'URL HTTPS invalida. (Ref. PB-SYNC-001)'}
 $secret=Read-Host 'Chave de sincronizacao (64 caracteres hexadecimais)' -AsSecureString
 $ptr=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($secret)
 try{$key=[Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)}finally{[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)}
 if($key -cnotmatch '^[a-f0-9]{64}$'){throw 'Chave invalida. (Ref. PB-SYNC-001)'}
 $ca=(Read-Host 'Caminho do cacert.pem oficial (bundle CA Mozilla/cURL)').Trim('"')
 if(!(Test-Path -LiteralPath $ca -PathType Leaf) -or !(Select-String -LiteralPath $ca -Pattern 'BEGIN CERTIFICATE' -Quiet)){throw 'Arquivo CA invalido. (Ref. PB-SYNC-001)'}
 $dest=Join-Path $private 'sync-cacert.pem';Copy-Item -LiteralPath $ca -Destination $dest -Force
 $json=@{url=$uri.AbsoluteUri;key=$key;cafile=$dest}|ConvertTo-Json -Compress
 [IO.File]::WriteAllText($file,$json,(New-Object Text.UTF8Encoding($false)))
 Write-Host 'Configuracao gravada fora da pasta publica. Inicie o PrimeGest uma vez com internet para confirmar o pareamento.' -ForegroundColor Green
}catch{Write-Error $_.Exception.Message;exit 1}
