# Compila fleca360 Finestra (fleca360.py) amb PyInstaller i deixa l'exe a erpweb/descarregues/fleca360.exe (04/12/2026).
# Cal el Python d'aquest ordinador amb: pip install pywebview pyinstaller
$ErrorActionPreference = 'Continue'   # PyInstaller escriu els avisos per stderr: amb 'Stop' el PowerShell 5.1 s'aturaria
$py = "$env:LOCALAPPDATA\Programs\Python\Python312\python.exe"
$surt = Join-Path $PSScriptRoot '..\erpweb\descarregues'
$tmp = Join-Path $env:TEMP 'fleca360-finestra-build'
& $py -m PyInstaller --noconfirm --clean --onefile --noconsole --name fleca360 `
    --icon (Join-Path $PSScriptRoot '..\escriptori\fleca360.ico') `
    --distpath $surt --workpath $tmp --specpath $tmp (Join-Path $PSScriptRoot 'fleca360.py')
if ($LASTEXITCODE -ne 0) { throw "No s'ha pogut compilar." }
Get-Item "$surt\fleca360.exe" | Select-Object Name, Length, LastWriteTime
