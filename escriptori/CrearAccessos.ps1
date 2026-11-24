# Crea a l'escriptori els accessos directes de fleca360 (24/11/2026):
#   fleca360 TPV / Oficina / Obrador → Chrome en mode quiosc (pantalla completa, sense barres ni X; tancar amb Alt+F4)
#   Convertir a ICO → arrossegar-hi una imatge per fer-ne una icona .ico
# Ús: botó dret → «Executar amb PowerShell», o:  powershell -ExecutionPolicy Bypass -File CrearAccessos.ps1
# Fa servir el perfil NORMAL de Chrome, perquè la marca del terminal sigui la mateixa que quan s'entra sense quiosc.
# Si a l'ordinador s'entra per una altra adreça, canvia $web.
param([string]$web = 'https://fleca360.com')
$aqui = Split-Path -Parent $MyInvocation.MyCommand.Path
$chrome = @("$env:ProgramFiles\Google\Chrome\Application\chrome.exe", "${env:ProgramFiles(x86)}\Google\Chrome\Application\chrome.exe", "$env:LOCALAPPDATA\Google\Chrome\Application\chrome.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $chrome) { Write-Host 'No es troba Google Chrome: instal·la''l primer.'; exit 1 }
$desk = [Environment]::GetFolderPath('Desktop'); $sh = New-Object -ComObject WScript.Shell
$opc = '--no-first-run --no-default-browser-check --disable-translate --disable-pinch --overscroll-history-navigation=0'
$accessos = @(
    @('fleca360 TPV',     "$web/tpvweb/tpv.html?p=entrar.php%3Fe%3Dcangirabent", 'fleca360-tenda.ico'),
    @('fleca360 Oficina', "$web/erpweb/login.php?m=oficina",                     'fleca360-oficina.ico'),
    @('fleca360 Obrador', "$web/erpweb/login.php?m=obrador",                     'fleca360-obrador.ico')
)
foreach ($a in $accessos) {
    $l = $sh.CreateShortcut((Join-Path $desk ($a[0] + '.lnk')))
    $l.TargetPath = $chrome; $l.WorkingDirectory = Split-Path $chrome
    $l.Arguments = "--kiosk `"$($a[1])`" $opc"
    $ico = Join-Path $aqui $a[2]; if (Test-Path $ico) { $l.IconLocation = "$ico,0" }
    $l.Description = "$($a[0]) (pantalla completa; tancar amb Alt+F4; tanca abans les altres finestres de Chrome)"
    $l.Save(); Write-Host "Fet: $($a[0])"
}
$l = $sh.CreateShortcut((Join-Path $desk 'Convertir a ICO.lnk'))
$l.TargetPath = "$env:SystemRoot\System32\WindowsPowerShell\v1.0\powershell.exe"
$l.Arguments = "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$(Join-Path $aqui 'ConvertirICO.ps1')`""
$l.WorkingDirectory = $aqui; $l.IconLocation = "$env:SystemRoot\System32\imageres.dll,67"
$l.Description = 'Arrossega-hi una imatge: en fa una icona .ico al costat'; $l.Save(); Write-Host 'Fet: Convertir a ICO'
