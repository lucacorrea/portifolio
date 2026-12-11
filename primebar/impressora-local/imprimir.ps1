param([Parameter(Mandatory=$true)][ValidateSet('list','print','pair')][string]$Action)
$ErrorActionPreference = 'Stop'
[Console]::InputEncoding = [System.Text.UTF8Encoding]::new($false)
[Console]::OutputEncoding = [System.Text.UTF8Encoding]::new($false)
Add-Type -AssemblyName System.Drawing
if ($Action -eq 'list') {
    $names = @([System.Drawing.Printing.PrinterSettings]::InstalledPrinters | ForEach-Object { [string]$_ })
    $default = [System.Drawing.Printing.PrinterSettings]::new().PrinterName
    # Only classify queues the spooler actually exposes; do not infer Wi-Fi vs Ethernet.
    $queues = @{}
    $ports = @{}
    try { Get-Printer -ErrorAction Stop | ForEach-Object { $queues[$_.Name] = $_ } } catch {}
    try { Get-PrinterPort -ErrorAction Stop | ForEach-Object { $ports[$_.Name] = $_ } } catch {}
    $devices = @($names | ForEach-Object {
        $name = $_
        $q = $queues[$name]
        $port = if ($q) { [string]$q.PortName } else { '' }
        $p = if ($port) { $ports[$port] } else { $null }
        $kind = 'unknown'
        if ($port -match '^USB[0-9]+$') { $kind = 'usb' }
        elseif ($port -match '^(WSD|IP_|TCP|IPP|https?://|\\)' -or ($p -and $p.PrinterHostAddress) -or ($q -and [string]$q.Type -eq 'Connection')) { $kind = 'network' }
        elseif ($port -match '^(LPT|COM)[0-9]+:?$') { $kind = 'cable' }
        elseif ($port -match '^(PORTPROMPT:|FILE:|NUL:|XPSPort:|SHRFAX:)') { $kind = 'virtual' }
        @{name=$name;kind=$kind;port=$port}
    })
    [Console]::WriteLine((@{printers=$names;default=$default;devices=$devices} | ConvertTo-Json -Depth 4 -Compress))
    exit 0
}
$job = [Console]::In.ReadToEnd() | ConvertFrom-Json
if ($Action -eq 'pair') {
    # Local interactive consent; no token is disclosed before the user accepts.
    $shell = New-Object -ComObject WScript.Shell
    $message = "Autorizar o PrimeGest a imprimir neste computador?`n`nSite: $($job.origin)`nImpressora: $($job.printer)`n`nConfirme somente se voce solicitou a sincronizacao no PrimeGest."
    $answer = $shell.Popup($message, 25, 'PrimeGest - Autorizar impressora', 4 + 32 + 256 + 4096)
    [Console]::WriteLine((@{approved=($answer -eq 6)} | ConvertTo-Json -Compress))
    exit 0
}
$doc = [System.Drawing.Printing.PrintDocument]::new()
$font = [System.Drawing.Font]::new('Consolas', 9, [System.Drawing.FontStyle]::Regular)
try {
    if (@([System.Drawing.Printing.PrinterSettings]::InstalledPrinters) -notcontains [string]$job.printer) { throw 'Impressora nao instalada' }
    $doc.PrinterSettings.PrinterName = [string]$job.printer
    if (-not $doc.PrinterSettings.IsValid) { throw 'Impressora invalida' }
    $doc.PrinterSettings.Copies = 1
    $doc.DocumentName = 'PrimeGest - Comprovante'
    $doc.PrintController = [System.Drawing.Printing.StandardPrintController]::new()
    $doc.DefaultPageSettings.Margins = [System.Drawing.Printing.Margins]::new(0,0,0,0)
    # Use the driver's paper size. A thermal roll must be set in Windows.
    $script:lines = [string[]](([string]$job.text) -split '\r?\n')
    $script:lineIndex = 0
    $script:remainder = ''
    $doc.add_PrintPage({
        param($sender, $eventArgs)
        $g = $eventArgs.Graphics
        $g.PageUnit = [System.Drawing.GraphicsUnit]::Display
        $rect = $g.VisibleClipBounds
        $width = [Math]::Min([double]$rect.Width, [double]$job.paper / 25.4 * 100) - 16
        $x = [single]($rect.Left + 8)
        $y = [single]($rect.Top + 8)
        $bottom = $rect.Bottom - 8
        $lineHeight = [single]($font.GetHeight($g) * 1.12)
        if ($width -lt 35 -or ($bottom - $y) -lt $lineHeight) { throw 'Area de impressao insuficiente' }
        while (($script:lineIndex -lt $script:lines.Count -or $script:remainder.Length -gt 0) -and ($y + $lineHeight -le $bottom)) {
            if ($script:remainder.Length -eq 0) {
                $script:remainder = $script:lines[$script:lineIndex]
                $script:lineIndex++
            }
            $part = $script:remainder
            while ($part.Length -gt 1 -and $g.MeasureString($part,$font).Width -gt $width) { $part = $part.Substring(0,$part.Length-1) }
            $script:remainder = $script:remainder.Substring($part.Length)
            $g.DrawString($part,$font,[System.Drawing.Brushes]::Black,$x,$y)
            $y += $lineHeight
        }
        $eventArgs.HasMorePages = ($script:lineIndex -lt $script:lines.Count -or $script:remainder.Length -gt 0)
    })
    $doc.Print()
    [Console]::WriteLine('{"queued":true}')
} finally { $font.Dispose(); $doc.Dispose() }
